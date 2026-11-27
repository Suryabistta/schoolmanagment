@extends('errors.minimal')

@section('title', __('School closed'))
@section('code', $school->name)
@section('message', __('This school has closed its account. Its website and app are no longer available.'))
