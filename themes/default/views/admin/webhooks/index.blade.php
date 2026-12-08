@extends('layouts.main')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>{{__('Webhooks')}}</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{route('home')}}">{{__('Dashboard')}}</a></li>
                        <li class="breadcrumb-item"><a class="text-muted" href="{{route('admin.webhooks.index')}}">{{__('Webhooks')}}</a></li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between">
                        <h5 class="card-title"><i class="fas fa-plug mr-2"></i>{{__('Webhooks')}}</h5>
                        @can('admin.webhooks.write')
                            <a href="{{route('admin.webhooks.create')}}" class="btn btn-sm btn-primary"><i class="fas fa-plus mr-1"></i>{{__('Create new')}}</a>
                        @endcan
                    </div>
                </div>
                <div class="card-body table-responsive">
                    <table class="table table-striped">
                        <thead>
                        <tr>
                            <th>{{__('Name')}}</th>
                            <th>{{__('Type')}}</th>
                            <th>{{__('URL')}}</th>
                            <th>{{__('Enabled')}}</th>
                            <th>{{__('Created at')}}</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($webhooks as $webhook)
                            <tr>
                                <td>{{ $webhook->name }}</td>
                                <td>{{ $webhook->type === 'discord' ? __('Discord') : __('Generic') }}</td>
                                <td>{{ $webhook->url }}</td>
                                <td>{{ $webhook->enabled ? __('Yes') : __('No') }}</td>
                                <td>{{ $webhook->created_at ? $webhook->created_at->diffForHumans() : '' }}</td>
                                <td class="text-right">
                                    @can('admin.webhooks.write')
                                        <form class="d-inline" method="post" action="{{route('admin.webhooks.destroy', $webhook->id)}}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-danger mr-1"><i class="fas fa-trash"></i></button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">{{__('No webhooks yet.')}}</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection
