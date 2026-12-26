"""T-081 loopback HTTP load against the synthetic quality fixture."""
import argparse
import concurrent.futures
import http.cookiejar
import json
import math
import re
import threading
import time
import urllib.error
import urllib.parse
import urllib.request


def failure_reference(error, path, started, batch_start):
    request_id = error.headers.get('X-Request-ID', '')
    return {
        'route': 'papers.index' if path == '/en/papers' else 'papers.show',
        'status': error.code,
        'request_id': request_id if re.fullmatch(r'[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}', request_id) else None,
        'start_offset_seconds': round(started - batch_start, 3),
        'elapsed_seconds': round(time.monotonic() - started, 3),
    }


def main():
    parser=argparse.ArgumentParser()
    parser.add_argument('fixture')
    parser.add_argument('--origin',default='http://127.0.0.1:8059')
    parser.add_argument('--seconds',type=int,default=600)
    args=parser.parse_args()
    url=urllib.parse.urlparse(args.origin)
    if url.scheme!='http' or url.hostname!='127.0.0.1' or url.path or args.seconds!=600:
        raise ValueError('Use the isolated loopback origin and approved 600-second profile')
    with open(args.fixture,encoding='utf-8') as file:
        fixture=json.load(file)
    assert len(fixture['users'])==50 and fixture['paper_count']==1000
    clients=[]
    for user in fixture['users']:
        if not re.fullmatch(r'quality-\d+@example\.test',user['email']):
            raise ValueError('Non-synthetic user')
        client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        with client.open(args.origin+'/en/login',timeout=30) as response:
            html=response.read().decode('utf8')
        token=re.search(r'name="_token" value="([^"]+)"',html).group(1)
        login=urllib.parse.urlencode({'_token':token,'email':user['email'],'password':'QualitySynthetic!123'}).encode()
        for attempt in range(3):
            try:
                with client.open(args.origin+'/en/login',data=login,timeout=30) as response:
                    response.read()
                    if response.geturl().endswith('/login'): raise RuntimeError('Synthetic login failed')
                break
            except urllib.error.HTTPError as error:
                if error.code!=429 or attempt==2: raise
                delay=max(1,min(61,int(error.headers.get('Retry-After','60'))+1))
                print(f'Login rate limit: waiting {delay}s before continuing setup',flush=True)
                time.sleep(delay)
        clients.append(client)
    print('50 synthetic authenticated sessions ready; 1000 papers',flush=True)
    barrier=threading.Barrier(51)
    batch_start=time.monotonic()
    deadline=batch_start+args.seconds
    results=[]
    failures=[]
    def worker(client,user):
        samples=[]
        worker_failures=[]
        barrier.wait()
        while time.monotonic()<deadline:
            for path in ('/en/papers',f'/en/papers/{user["paper"]}'):
                if time.monotonic()>=deadline: break
                t=time.monotonic()
                try:
                    with client.open(args.origin+path,timeout=30) as response:
                        response.read(); code=response.status if response.geturl().endswith(path) else 599
                except urllib.error.HTTPError as error:
                    code=error.code
                    if code >= 500:
                        worker_failures.append(failure_reference(error, path, t, batch_start))
                    error.close()
                except (OSError,ValueError):
                    code=599
                samples.append((time.monotonic()-t,code))
        return samples, worker_failures
    with concurrent.futures.ThreadPoolExecutor(max_workers=50) as pool:
        futures=[pool.submit(worker,client,user) for client,user in zip(clients,fixture['users'])]
        barrier.wait()
        started=time.monotonic()
        for f in futures:
            samples, worker_failures = f.result()
            results.extend(samples)
            failures.extend(worker_failures)
    durations=sorted(x[0] for x in results)
    codes={str(code):sum(1 for _,c in results if c==code) for code in set(c for _,c in results)}
    p95=durations[math.ceil(len(durations)*.95)-1]
    errors=sum(1 for _,c in results if c>=500)/len(results)
    summary={'users':50,'papers':1000,'duration_seconds':round(time.monotonic()-started,3),'requests':len(results),'status_counts':codes,'p95_seconds':round(p95,3),'server_error_rate':errors,'pass':p95<=2 and errors<.01 and all(c==200 for _,c in results)}
    summary['http_5xx'] = sorted(failures, key=lambda item: item['start_offset_seconds'])
    print(json.dumps(summary),flush=True)

if __name__=='__main__':main()
