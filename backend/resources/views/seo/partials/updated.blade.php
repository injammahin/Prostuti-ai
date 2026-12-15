@if ($updated)
    <p class="mt-2 text-sm text-muted-foreground"><a href="/about" class="font-semibold text-primary underline underline-offset-2">bd3schools</a> · যাচাই করে প্রকাশিত (Checked &amp; published) · সর্বশেষ হালনাগাদ (Last updated): <time datetime="{{ $updated->toIso8601String() }}">{{ \App\Services\Bangla::date($updated) }}</time> · <a href="/about" class="text-primary">আমরা কীভাবে যাচাই করি</a></p>
@endif
