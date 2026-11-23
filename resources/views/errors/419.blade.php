@extends('errors.minimal')

@section('title', __('Session expired'))
@section('code', '419')
@section('description', __('For your security, forms expire after a while. Go back, refresh the page and submit again.'))
@section('message', __('Your session expired. Please go back and try again'))
