@extends('errors.minimal')

@section('title', __('Temporarily unavailable'))
@section('code', $school->name)
@section('message', __('This website is temporarily unavailable. Please check back later.'))
