<?php

namespace App\Console\Commands;

use App\Rag\QuestionAnswerer;
use Illuminate\Console\Command;

class AskDocuments extends Command
{
    protected $signature = 'docs:ask {question*}';

    protected $description = 'Ask a question about the indexed documents';

    public function handle(QuestionAnswerer $answerer): int
    {
        if (config('docqa.demo')) {
            $this->warn('Demo mode: scripted AI replies');
        }

        $answer = $answerer->ask(implode(' ', $this->argument('question')));

        $this->newLine();
        $this->line($answer->text);
        $this->newLine();

        $this->table(['#', 'Document', 'Where', 'Score', 'Cited'], array_map(fn ($s, $i) => [
            $i + 1, $s->documentTitle, $s->location(), number_format($s->score, 3), in_array($i + 1, $answer->cited, true) ? '✓' : '',
        ], $answer->sources, array_keys($answer->sources)));

        $this->line(sprintf('<fg=gray>embed %sms · search %sms over %d chunks · llm %sms</>',
            $answer->timings['embed'], $answer->timings['search'], $answer->searched, $answer->timings['llm']));

        return self::SUCCESS;
    }
}
