@extends('layouts.main')

@section('content')
    <!-- CONTENT HEADER -->
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>{{__('Notification Templates')}}</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{route('home')}}">{{__('Dashboard')}}</a></li>
                        <li class="breadcrumb-item"><a class="text-muted"
                                                       href="{{route('admin.notification-templates.index')}}">{{__('Notification Templates')}}</a></li>
                    </ol>
                </div>
            </div>
        </div>
    </section>
    <!-- END CONTENT HEADER -->

    <!-- MAIN CONTENT -->
    <section class="content">
        <div class="container-fluid">

            <div class="card">

                <div class="card-header">
                    <div class="d-flex justify-content-between">
                        <h5 class="card-title"><i class="fas fa-envelope-open-text mr-2"></i>{{__('Notification Templates')}}</h5>
                        @can('admin.notification_templates.write')
                            <a href="{{route('admin.notification-templates.create')}}" class="btn btn-sm btn-primary"><i
                                    class="fas fa-plus mr-1"></i>{{__('Create new')}}</a>
                        @endcan
                    </div>
                </div>

                <div class="card-body table-responsive">
                    <table class="table table-striped">
                        <thead>
                        <tr>
                            <th>{{__('Name')}}</th>
                            <th>{{__('Title')}}</th>
                            <th>{{__('Created at')}}</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($templates as $template)
                            <tr>
                                <td>{{ $template->name }}</td>
                                <td>{{ $template->title }}</td>
                                <td>{{ $template->created_at ? $template->created_at->diffForHumans() : '' }}</td>
                                <td class="text-right">
                                    @can('admin.notification_templates.write')
                                        <a data-content="{{__('Edit')}}" data-toggle="popover" data-trigger="hover" data-placement="top" href="{{route('admin.notification-templates.edit', $template->id)}}" class="btn btn-sm btn-info mr-1"><i class="fas fa-pen"></i></a>
                                        <form class="d-inline" onsubmit="return submitResult(this);" method="post" action="{{route('admin.notification-templates.destroy', $template->id)}}">
                                            @csrf
                                            @method('DELETE')
                                            <button data-content="{{__('Delete')}}" data-toggle="popover" data-trigger="hover" data-placement="top" class="btn btn-sm btn-danger mr-1"><i class="fas fa-trash"></i></button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">{{__('No notification templates yet.')}}</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>

                </div>
            </div>

        </div>
        <!-- END CUSTOM CONTENT -->

    </section>
    <!-- END CONTENT -->
    <script>
        function submitResult(form) {
            Swal.fire({
                title: '{{ __('Are you sure?') }}',
                text: '{{ __('This action will permanently delete the template') }}',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: '{{ __('Yes, delete it!') }}',
                cancelButtonText: '{{ __('Cancel') }}',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });

            return false;
        }
    </script>

@endsection
