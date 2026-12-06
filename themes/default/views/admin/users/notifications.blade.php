@extends('layouts.main')
@section('content')
    <!-- CONTENT HEADER -->
    <section class="content-header">
        <div class="container-fluid">
            <div class="mb-2 row">
                <div class="col-sm-6">
                    <h1>{{__('Users')}}</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{route('home')}}">{{__('Dashboard')}}</a></li>
                        <li class="breadcrumb-item"><a href="{{route('admin.users.index')}}">{{__('Users')}}</a></li>
                        <li class="breadcrumb-item"><a class="text-muted"
                                                       href="{{route('admin.users.notifications.index')}}">{{__('Notifications')}}</a></li>
                    </ol>
                </div>
            </div>
        </div>
    </section>
    <!-- END CONTENT HEADER -->

    <!-- MAIN CONTENT -->
    <section class="content">
        <div class="container-fluid">

            <div class="row">
                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-body">
                            <form action="{{route('admin.users.notifications.notify')}}" method="POST">
                                @csrf
                                @method('POST')

                                <div class="form-group">
                                    <input id="all" name="all"
                                           type="checkbox" value="1" autocomplete="off"
                                           onchange="toggleClass('users-form', 'd-none')">
                                    <label for="all">{{__('All')}}</label><br>
                                    <div id="users-form">
                                        <label>{{__('Users')}}</label><br>
                                        <select id="users" name="users[]" class="form-control" multiple></select>

                                        <label>{{__('Roles')}}</label><br>
                                        <select id="roles" name="roles[]" onchange="toggleClass('users', 'd-none')" class="form-control" multiple>
                                            @foreach($roles as $role)
                                                <option value="{{$role->id}}">{{$role->name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @error('all')
                                        <div class="invalid-feedback d-block">
                                            {{$message}}
                                        </div>
                                    @enderror
                                    @error('users')
                                        <div class="invalid-feedback d-block">
                                            {{$message}}
                                        </div>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label>{{__('Send via')}}</label><br>
                                    <input value="database" id="database" name="via[]"
                                           type="checkbox" autocomplete="off">
                                    <label for="database">{{__('Database')}}</label>
                                    <br>
                                    <input value="mail" id="mail" name="via[]"
                                           type="checkbox" autocomplete="off">
                                    <label for="mail">{{__('Email')}}</label>
                                    @error('via')
                                        <div class="invalid-feedback d-block">
                                            {{$message}}
                                        </div>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label for="template_id">{{__('Notification template')}}</label>
                                    <select id="template_id" name="template_id" class="form-control">
                                        <option value="">{{__('No template - write your own below')}}</option>
                                        @foreach($templates as $template)
                                            <option value="{{$template->id}}" data-title="{{ $template->title }}" data-content="{{ $template->content }}" @selected(old('template_id') == $template->id)>{{$template->name}}</option>
                                        @endforeach
                                    </select>
                                    <small class="form-text text-muted">
                                        {{__('Choosing a template fills in the title and content below. You can still edit them before sending.')}}
                                        <a href="{{route('admin.notification-templates.index')}}">{{__('Manage templates')}}</a>
                                    </small>
                                    @error('template_id')
                                    <div class="invalid-feedback d-block">
                                        {{$message}}
                                    </div>
                                    @enderror
                                </div>

                                <div class="form-group" >
                                    <label for="title">{{__('Title')}}</label>
                                    <input value="{{old('title')}}" id="title" name="title"
                                        type="text"
                                        class="form-control @error('title') is-invalid @enderror">
                                    @error('title')
                                    <div class="invalid-feedback">
                                        {{$message}}
                                    </div>
                                    @enderror
                                </div>
                                <div class="form-group">
                                    <label for="content">{{__('Content')}}</label>
                                    <textarea id="content"
                                            name="content"
                                            type="content"
                                            class="form-control @error('content') is-invalid @enderror">
                                        {{old('content')}}
                                    </textarea>
                                    @isset($placeholders)
                                        <small class="form-text text-muted">
                                            {{__('Placeholders are replaced for each user:')}} {{ implode(', ', $placeholders) }}
                                        </small>
                                    @endisset
                                    @error('content')
                                    <div class="text-danger">
                                        {{$message}}
                                    </div>
                                    @enderror
                                </div>
                                <div class="text-right form-group">
                                    <button type="submit" class="btn btn-primary">{{__('Submit')}}</button>
                                </div>

                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>


    </section>
    <!-- END CONTENT -->
    <script>
        document.addEventListener('DOMContentLoaded', (event) => {
            // Summernote
            $('#content').summernote({
                height: 100,
                toolbar: [
                    [ 'style', [ 'style' ] ],
                    [ 'font', [ 'bold', 'italic', 'underline', 'strikethrough', 'superscript', 'subscript', 'clear'] ],
                    [ 'fontname', [ 'fontname' ] ],
                    [ 'fontsize', [ 'fontsize' ] ],
                    [ 'color', [ 'color' ] ],
                    [ 'para', [ 'ol', 'ul', 'paragraph', 'height' ] ],
                    [ 'table', [ 'table' ] ],
                    [ 'insert', [ 'link'] ],
                    [ 'view', [ 'undo', 'redo', 'fullscreen', 'codeview', 'help' ] ]
                ]
            })

            // Fill title and content from the chosen notification template
            document.getElementById('template_id').addEventListener('change', function () {
                var option = this.options[this.selectedIndex];
                if (!option.value) {
                    return;
                }
                document.getElementById('title').value = option.dataset.title || '';
                if (window.jQuery && $('#content').summernote) {
                    $('#content').summernote('code', option.dataset.content || '');
                } else {
                    document.getElementById('content').value = option.dataset.content || '';
                }
            });

            function initUserSelect(data) {
                $('#roles').select2();
                $('#users').select2({
                    ajax: {
                        url: '/admin/users.json',
                        dataType: 'json',
                        delay: 250,

                        data: function (params) {
                            return {
                                filter: { email: params.term },
                                page: params.page,
                            };
                        },

                        processResults: function (data, params) {
                            return { results: data };
                        },

                        cache: true,
                    },
                    data: data,
                    minimumInputLength: 2,
                    templateResult: function (data) {
                        if (data.loading) return data.text;
                        const $container = $(
                            "<div class='clearfix select2-result-users' style='display:flex;'>" +
                                "<div class='select2-result-users__avatar' style='display:flex;align-items:center;'><img class='img-circle img-bordered-s' src='" + data.avatarUrl + "?s=40' /></div>" +
                                "<div class='select2-result-users__meta' style='margin-left:10px'>" +
                                    "<div class='select2-result-users__username' style='font-size:16px;'></div>" +
                                    "<div class='select2-result-users__email' style='font-size=13px;'></div>" +
                                "</div>" +
                            "</div>"
                        );

                        $container.find(".select2-result-users__username").text(data.name);
                        $container.find(".select2-result-users__email").text(data.email);

                        return $container;
                    },
                    templateSelection: function (data) {
                            $container = $('<div> \
                                            <span> \
                                                <img class="img-rounded img-bordered-xs" src="' + data.avatarUrl + '?s=120" style="height:24px;margin-top:-4px;" alt="User Image"> \
                                            </span> \
                                            <span class="select2-selection-users__username" style="padding-left:10px;padding-right:10px;"></span> \
                                        </div>');
                            $container.find(".select2-selection-users__username").text(data.name);
                            return $container;
                        }
                    })
                }
                initUserSelect()
            })

        function toggleClass(id, className) {
            document.getElementById(id).classList.toggle(className)
        }
    </script>


@endsection
