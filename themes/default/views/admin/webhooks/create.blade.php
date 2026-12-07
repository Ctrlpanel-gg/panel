@extends('layouts.main')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>{{__('Discord Webhooks')}}</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{route('home')}}">{{__('Dashboard')}}</a></li>
                        <li class="breadcrumb-item"><a href="{{route('admin.webhooks.index')}}">{{__('Discord Webhooks')}}</a></li>
                        <li class="breadcrumb-item"><a class="text-muted" href="{{route('admin.webhooks.create')}}">{{__('Create')}}</a></li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-body">
                            <form action="{{route('admin.webhooks.store')}}" method="POST">
                                @csrf

                                <div class="form-group">
                                    <label for="name">{{__('Name')}}</label>
                                    <input value="{{old('name')}}" id="name" name="name" type="text"
                                           class="form-control @error('name') is-invalid @enderror" required="required">
                                    @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label for="url">{{__('Discord webhook URL')}}</label>
                                    <input value="{{old('url')}}" id="url" name="url" type="url"
                                           class="form-control @error('url') is-invalid @enderror" placeholder="https://discord.com/api/webhooks/..." required="required">
                                    <small class="form-text text-muted">{{__('Paste a Discord channel webhook URL. A message is sent there when a user is created.')}}</small>
                                    @error('url')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="enabled" name="enabled" value="1" @checked(old('enabled', true))>
                                        <label class="custom-control-label" for="enabled">{{__('Enabled')}}</label>
                                    </div>
                                </div>

                                <div class="form-group text-right">
                                    <button type="submit" class="btn btn-primary">{{__('Submit')}}</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
