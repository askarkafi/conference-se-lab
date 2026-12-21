<?php

namespace App\Modules\Registration\Application;

use LogicException;

final class PaymentSimulator
{
    public function sign(string $reference, int $amount, string $providerReference, string $outcome): string
    {
        $key=(string)config('app.key');
        if ($key==='') { throw new LogicException('Application key required for simulator'); }
        return hash_hmac('sha256',json_encode([$reference,$amount,$providerReference,$outcome],JSON_THROW_ON_ERROR),$key);
    }

    public function verify(string $reference,int $amount,string $providerReference,string $outcome,string $signature): bool
    {
        return in_array($outcome,['success','failure'],true) && hash_equals($this->sign($reference,$amount,$providerReference,$outcome),$signature);
    }
}
