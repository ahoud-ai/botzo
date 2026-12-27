<?php

namespace App\Services\IntelliReply;

/** Keeps large models off the platform key, where Botzo pays for every reply. */
class AiModelPolicy
{
    /** @return list<string> */
    public function platformKeyModels(): array
    {
        return array_values((array) config('intellireply.platform_key.models', []));
    }

    public function allows(string $model, ?string $keySource): bool
    {
        return $keySource !== 'global' || in_array($model, $this->platformKeyModels(), true);
    }

    /** The model a request really uses: settings saved before this rule may still name a large one. */
    public function modelFor(string $model, ?string $keySource): string
    {
        return $this->allows($model, $keySource) ? $model : (string) config('intellireply.platform_key.fallback_model');
    }
}
