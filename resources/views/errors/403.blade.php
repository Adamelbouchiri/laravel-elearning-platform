@extends('errors.layout')
@section('title', 'This page is not open to you')
@section('message')
    {{ in_array($exception->getMessage(), ["", "This action is unauthorized."], true) ? "It belongs to another class or person. Check that you are logged in with the right account." : $exception->getMessage() }}
@endsection
