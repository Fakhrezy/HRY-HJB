@extends('layouts.shop')

@section('content')
<div class="mx-auto max-w-[800px] px-6 pb-20 lg:px-0">
    <div class="border-b border-line pb-8 pt-12">
        <h1 class="font-serif text-[40px] font-normal leading-[48px] tracking-[-0.01em]">@yield('title')</h1>
    </div>
    <div class="prose-page mt-10 space-y-6 text-[16px] leading-7 [&_h2]:mt-10 [&_h2]:font-serif [&_h2]:text-[24px] [&_h2]:leading-8 [&_li]:ml-5 [&_ol]:list-decimal [&_ol]:space-y-2 [&_ul]:list-disc [&_ul]:space-y-2 [&_a]:text-accent [&_a]:underline [&_a]:underline-offset-4">
        @yield('page')
    </div>
</div>
@endsection
