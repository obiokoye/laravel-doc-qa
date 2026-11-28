<?php

namespace App\Rag;

/** Anything that can complete a prompt. PrismLlmClient is real; ScriptedLlmClient is the demo/test fake. */
interface LlmClient
{
    public function complete(string $system, string $prompt): string;

    public function name(): string;
}
