@extends('layouts.master')

@php $__loc = in_array(app()->getLocale(), ['vi','en','de']) ? app()->getLocale() : 'vi'; @endphp

@section('page_title', 'Chính sách bảo mật — Lotto Live')
@section('page_description', 'Chính sách bảo mật ứng dụng Lotto Live — tra cứu kết quả xổ số kiến thiết 3 miền tại Việt Nam. Thông tin thu thập, bảo mật dữ liệu và quyền của người dùng.')

@push('schema_markup')
<script type="application/ld+json">
{"@context":"https://schema.org","@type":"WebPage","name":"Chính sách bảo mật — Lotto Live","url":"{{ url('/page/chinh-sach-bao-mat-lotto-live') }}","inLanguage":"vi","dateModified":"2026-02-27"}
</script>
@endpush

@section('content')
    @includeFirst(['lamgame.pages.legal.content.lotto-privacy-' . $__loc, 'lamgame.pages.legal.content.lotto-privacy-vi'])
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/legal.css') }}">
@endpush
