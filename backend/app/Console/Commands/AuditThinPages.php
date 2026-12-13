<?php

namespace App\Console\Commands;

use App\Http\Controllers\SitemapController;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

#[Signature('seo:thin-pages {--min=300 : Pages with fewer words than this are listed as thin} {--section=* : Only these sitemap sections}')]
#[Description('Count the words of every page in the sitemap and list the thin ones (saved to storage/app/thin-pages.csv)')]
class AuditThinPages extends Command
{
    public function handle(SitemapController $sitemap, Kernel $kernel): int
    {
        $min = (int) $this->option('min');
        $sections = $this->option('section') ?: SitemapController::SECTIONS;
        $rows = [];
        $thin = [];

        foreach ($sections as $section) {
            $counts = ['<150' => 0, '150-299' => 0, '300-599' => 0, '600+' => 0, 'not 200' => 0];

            foreach ($sitemap->urls($section)->keys() as $path) {
                $response = $kernel->handle(Request::create($path));

                if ($response->getStatusCode() !== 200) {
                    $counts['not 200']++;
                    $thin[] = [$section, $path, 'status '.$response->getStatusCode()];

                    continue;
                }

                $words = $this->words((string) $response->getContent());
                $counts[match (true) {
                    $words < 150 => '<150',
                    $words < 300 => '150-299',
                    $words < 600 => '300-599',
                    default => '600+',
                }]++;

                if ($words < $min) {
                    $thin[] = [$section, $path, $words];
                }
            }

            $rows[] = [$section, array_sum($counts), ...array_values($counts)];
        }

        $this->table(['Section', 'Pages', '<150 words', '150-299', '300-599', '600+', 'Not 200'], $rows);

        $file = storage_path('app/thin-pages.csv');
        $handle = fopen($file, 'w');
        fputcsv($handle, ['section', 'path', 'words']);
        foreach ($thin as $line) {
            fputcsv($handle, $line);
        }
        fclose($handle);

        $this->info(count($thin)." pages under {$min} words (or not 200). List: {$file}");

        return self::SUCCESS;
    }

    /**
     * Words a reader sees in the page's main content, without menus, footer, scripts and styles.
     */
    private function words(string $html): int
    {
        if (preg_match('#<main[^>]*>(.*)</main>#su', $html, $main)) {
            $html = $main[1];
        }

        $text = strip_tags((string) preg_replace('#<(script|style|nav)\b[^>]*>.*?</\1>#su', ' ', $html));

        return count(preg_split('/\s+/u', trim(html_entity_decode($text)), -1, PREG_SPLIT_NO_EMPTY));
    }
}
