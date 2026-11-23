@extends('errors.minimal')

@section('title', __('Server error'))
@section('code', '500')
@section('description', __('Please try again in a minute. If it keeps happening, contact the school office.'))
@section('message', __('Something went wrong on our side'))
