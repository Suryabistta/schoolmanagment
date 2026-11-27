@extends('layouts.admin')

@section('title', __('Dashboard'))

{{-- One dashboard per role, all in the same visual language (DashboardController). --}}
@section('content')
    @include('admin.dashboard.'.$role)
@endsection
