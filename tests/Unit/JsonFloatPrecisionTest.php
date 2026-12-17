<?php

namespace Tests\Unit;

use App\Providers\AppServiceProvider;
use Tests\TestCase;

class JsonFloatPrecisionTest extends TestCase
{
    public function test_floats_stay_short_in_json_whatever_the_server_setting(): void
    {
        $before = ini_set('serialize_precision', '100');

        try {
            $this->assertNotSame('1.05', json_encode(1.05), 'The server setting that broke voice calls.');

            (new AppServiceProvider($this->app))->register();

            $this->assertSame('{"speed":1.05}', json_encode(['speed' => (float) config('web_widget.voice.speed')]));
        } finally {
            ini_set('serialize_precision', (string) $before);
        }
    }
}
