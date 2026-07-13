@extends('layouts.app')

@section('title', 'Add Student')

@section('content')
    @include('students._form', ['isEdit' => false])
@endsection
