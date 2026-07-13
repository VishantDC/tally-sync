@extends('layouts.app')

@section('title', 'Edit Student')

@section('content')
    @include('students._form', ['isEdit' => true, 'student' => $student])
@endsection
