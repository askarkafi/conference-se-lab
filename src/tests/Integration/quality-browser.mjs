import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import { writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const origin = 'http://127.0.0.1:8059';
const browser = spawn('C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', [
  '--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check',
  '--disable-background-networking', '--disable-component-update',
  `--user-data-dir=${resolve('.venv/t081-browser-profile-'+Date.now())}`, '--remote-debugging-pipe', 'about:blank',
], {stdio: ['ignore', 'ignore', 'ignore', 'pipe', 'pipe'], windowsHide: true});
const [input, output] = browser.stdio.slice(3);
const waiting = new Map(), exceptions = [], errors = [], http = [], spans = [];
let id = 0, buffer = '';
output.setEncoding('utf8');
output.on('data', chunk => {
  buffer += chunk;
  for (let end; (end = buffer.indexOf('\0')) !== -1;) {
    const message = JSON.parse(buffer.slice(0, end));
    buffer = buffer.slice(end + 1);
    if (message.method === 'Runtime.exceptionThrown') exceptions.push(message.params.exceptionDetails.text);
    if (message.method === 'Log.entryAdded' && message.params.entry.level === 'error') errors.push(message.params.entry.text);
    if (message.method === 'Network.responseReceived') http.push([message.params.response.url, message.params.response.status]);
    const handler = waiting.get(message.id);
    if (!handler) continue;
    waiting.delete(message.id);
    if (message.error) handler.reject(new Error(JSON.stringify(message.error)));
    else handler.resolve(message.result);
  }
});
function send(method, params = {}, sessionId) {
  const messageId = ++id;
  return new Promise((resolve, reject) => {
    const timer = setTimeout(() => reject(new Error(`Timed out: ${method}`)), 10000);
    waiting.set(messageId, {
      resolve: r => { clearTimeout(timer); resolve(r); },
      reject: e => { clearTimeout(timer); reject(e); },
    });
    input.write(JSON.stringify({id: messageId, method, params, sessionId}) + '\0');
  });
}
try {
  const browserVersion = await send('Browser.getVersion');
  console.log(browserVersion.userAgent);
  const {targetId} = await send('Target.createTarget', {url: 'about:blank'});
  const {sessionId} = await send('Target.attachToTarget', {targetId, flatten: true});
  const call = (method, params) => send(method, params, sessionId);
  await Promise.all(['Page', 'Runtime', 'Network', 'Log'].map(domain => call(domain + '.enable')));
  const evalJs = async expression => {
    const answer = await call('Runtime.evaluate', {expression, awaitPromise: true, returnByValue: true});
    if (answer.exceptionDetails) throw new Error(JSON.stringify(answer.exceptionDetails));
    return answer.result.value;
  };
  const wait = async (path, selector) => {
    for (let i=0; i<70; i++) {
      const state = await evalJs(`location.pathname === ${JSON.stringify(path)} && document.readyState === 'complete' && document.querySelector(${JSON.stringify(selector)}) !== null`);
      if (state) return;
      await new Promise(resolve => setTimeout(resolve, 75));
    }
    throw new Error(`Did not reach ${path} / ${selector}; got ${await evalJs('location.href')}`);
  };
  const go = async (path, selector) => {
    await call('Page.navigate', {url: origin + path});
    await wait(path, selector);
  };
  const screenshot = async label => {
    const shot = await call('Page.captureScreenshot', {format:'png', captureBeyondViewport:false});
    await writeFile(`.venv/T-081-${label}.png`, Buffer.from(shot.data,'base64'));
  };
  const size = (width, height) => call('Emulation.setDeviceMetricsOverride', {width,height,deviceScaleFactor:1,mobile:false});
  const tab = async () => {
    for (const type of ['keyDown','keyUp']) await call('Input.dispatchKeyEvent', {type,key:'Tab',code:'Tab',windowsVirtualKeyCode:9});
  };
  await call('DOM.enable');
  const inspect = async (lang, width, selector) => {
    await size(width, 900);
    const state = await evalJs(`({lang:document.documentElement.lang,dir:document.documentElement.dir,overflow:document.documentElement.scrollWidth>innerWidth,has:!!document.querySelector(${JSON.stringify(selector)})})`);
    assert.equal(state.lang,lang); assert.equal(state.dir,lang==='fa'?'rtl':'ltr'); assert.equal(state.overflow,false,JSON.stringify(state)); assert.equal(state.has,true);
    spans.push({lang,width,path:await evalJs('location.pathname')});
  };
  const submit = async (selector, data) => {
    await evalJs(`(() => { const f = document.querySelector(${JSON.stringify(selector)});
    for (const [k,v] of Object.entries(${JSON.stringify(data)})) { const input = f.elements.namedItem(k); if (input.type==='checkbox') input.checked = v; else input.value = v; } f.requestSubmit(); })()`);
  };
  const conference=process.argv[2];
  const results=[];
  for (const [lang,user] of [['fa',1],['en',2]]) {
    await size(390,900);
    await go(`/${lang}/login`,'#email');
    await submit('form',{email:`quality-${user}@example.test`,password:'QualitySynthetic!123'});
    await wait(`/${lang}`,'a[href$="/papers"]');
    for (const width of [390,1440]) {
      await size(width,900);
      for (const [suffix,selector] of [['papers','#pdf'],['registration','#registration'],['program','#public-session-0']]) {
        const path=`/${lang}/events/${conference}/${suffix}`;
        await go(path,selector);
        const state=await evalJs(`(() => {const fields=[...document.querySelectorAll('main input:not([type=hidden]),main select,main textarea')];return {lang:document.documentElement.lang,dir:document.documentElement.dir,overflow:document.documentElement.scrollWidth>innerWidth,unlabelled:fields.filter(e=>!e.labels?.length&&!e.getAttribute('aria-label')&&!e.getAttribute('aria-labelledby')).map(e=>e.name),rawKeys:/\b(papers|registration|program)\.[a-z_]+\b/.test(document.querySelector('main').innerText),time:document.querySelector('main').innerText.includes('09:00')}})()`);
        assert.equal(state.lang,lang); assert.equal(state.dir,lang==='fa'?'rtl':'ltr');
        results.push({lang,width,suffix,...state});
        if(suffix==='papers'&&width===390){
          await evalJs('document.activeElement.blur()');
          const focused=[];
          for(let n=0;n<24;n++){await tab();focused.push(await evalJs('document.activeElement.id||document.activeElement.tagName'));}
          results.push({lang,keyboard:focused,uniqueFocus:new Set(focused).size});
        }
      }
    }
    await go(`/${lang}/events/${conference}/papers`,'#pdf');
    const {root}=await call('DOM.getDocument');
    const {nodeId}=await call('DOM.querySelector',{nodeId:root.nodeId,selector:'#pdf'});
    await call('DOM.setFileInputFiles',{nodeId,files:[resolve('src/tests/Fixtures/anonymous-paper.pdf')]});
    const track=await evalJs("[...document.querySelector('#track_id').options].find(o=>o.value)?.value");
    await submit('form[enctype]',{title:'Synthetic browser '+lang,abstract:'Synthetic browser manuscript',anonymous:true,track_id:track});
    let path;
    for(let n=0;n<100;n++){path=await evalJs('location.pathname');if(new RegExp(`^/${lang}/papers/\\d+$`).test(path))break;await new Promise(r=>setTimeout(r,100));}
    assert.match(path,new RegExp(`^/${lang}/papers/\\d+$`),JSON.stringify(await evalJs(`({errors:[...document.querySelectorAll('.field-error')].map(e=>e.textContent),invalid:[...document.querySelectorAll('form[enctype] :invalid')].map(e=>[e.name,e.validationMessage]),body:document.querySelector('main').innerText.slice(0,500)})`)));
    await go(`/${lang}/events/${conference}/registration`,'#registration');
    await evalJs("document.querySelector('section[aria-labelledby=registration] form button').click()");
    await new Promise(r=>setTimeout(r,1000));
    const registered=await evalJs("document.querySelector('section[aria-labelledby=history]')?.innerText||document.querySelector('main').innerText");
    assert.match(registered,lang==='en'?/Confirmed/:/تأیید|تایید|قطعی/);
    results.push({lang,submission:path,registration:registered});
    await go(`/${lang}/papers`,'main');
    await submit('form[action$="/logout"]',{});
    await wait(`/${lang}/login`,'#email');
  }
  const evidence={results,exceptions,errors};
  await writeFile('.venv/T-081-browser.json',JSON.stringify(evidence,null,2));console.log(JSON.stringify(evidence));
} finally {browser.kill();}
