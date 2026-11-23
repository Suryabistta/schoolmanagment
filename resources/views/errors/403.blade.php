@extends('errors.minimal')

@section('title', __('Access denied'))
@section('code', '403')
@section('description', __('If you think you should have access, ask your school admin.'))
@section('message', __('You don\'t have permission to view this page'))
