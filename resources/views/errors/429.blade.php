@extends('errors.minimal')

@section('title', __('Too many requests'))
@section('code', '429')
@section('description', __('You tried this too many times in a short time. Wait a minute, then try again.'))
@section('message', __('Too many requests. Please wait a moment and try again'))
