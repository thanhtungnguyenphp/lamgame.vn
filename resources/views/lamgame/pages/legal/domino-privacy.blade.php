@extends('layouts.master')

@php $__loc = in_array(app()->getLocale(), ['vi','en','de']) ? app()->getLocale() : 'vi'; @endphp

@section('page_title', 'Privacy Policy — Domino Club | LamGame.vn')
@section('page_description', 'Privacy Policy for Domino Club (vn.lamgame.dominoclub) — 100% offline board game by LamGame.vn. No personal data collected, no internet access required.')

@push('schema_markup')
<script type="application/ld+json">
{"@context":"https://schema.org","@type":"WebPage","name":"Privacy Policy — Domino Club","url":"{{ url('/privacy-policy-domino-club') }}","inLanguage":"{{ $__loc }}","dateModified":"2026-11-27"}
</script>
@endpush

@section('content')
    @includeFirst(['lamgame.pages.legal.content.domino-privacy-' . $__loc, 'lamgame.pages.legal.content.domino-privacy-vi'])
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/legal.css') }}">
@endpush
