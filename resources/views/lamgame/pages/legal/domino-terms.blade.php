@extends('layouts.master')

@php $__loc = in_array(app()->getLocale(), ['vi','en','de']) ? app()->getLocale() : 'vi'; @endphp

@section('page_title', 'Điều khoản Sử dụng — Domino Club | LamGame.vn')
@section('page_description', 'Điều khoản & Điều lệ Sử dụng ứng dụng Domino Club (vn.lamgame.dominoclub) — trò chơi cờ bàn Domino truyền thống, không cờ bạc, bởi LamGame.vn.')

@push('schema_markup')
<script type="application/ld+json">
{"@context":"https://schema.org","@type":"WebPage","name":"Điều khoản Sử dụng — Domino Club","url":"{{ url('/terms-of-service-domino-club') }}","inLanguage":"{{ $__loc }}","dateModified":"2026-11-27"}
</script>
@endpush

@section('content')
    @includeFirst(['lamgame.pages.legal.content.domino-terms-' . $__loc, 'lamgame.pages.legal.content.domino-terms-vi'])
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/legal.css') }}">
@endpush
