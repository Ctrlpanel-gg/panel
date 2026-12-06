<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotificationTemplate;
use App\Services\NotificationService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NotificationTemplateController extends Controller
{
    const READ_PERMISSION = "admin.notification_templates.read";
    const WRITE_PERMISSION = "admin.notification_templates.write";

    /**
     * Display a listing of the resource.
     *
     * @return Application|Factory|View|Response
     */
    public function index()
    {
        $this->checkAnyPermission([
            self::READ_PERMISSION,
            self::WRITE_PERMISSION,
        ]);

        $templates = NotificationTemplate::orderBy('name')->get();

        return view('admin.notification_templates.index')->with([
            'templates' => $templates,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Application|Factory|View|Response
     */
    public function create()
    {
        $this->checkPermission(self::WRITE_PERMISSION);

        return view('admin.notification_templates.create')->with([
            'placeholders' => NotificationService::availablePlaceholders(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return RedirectResponse
     */
    public function store(Request $request)
    {
        $this->checkPermission(self::WRITE_PERMISSION);

        $request->validate([
            'name' => 'required|string|max:191',
            'title' => 'required|string|max:191',
            'content' => 'required|string|max:10000',
        ]);

        NotificationTemplate::create([
            'name' => $request->name,
            'title' => $request->title,
            'content' => $request->content,
        ]);

        return redirect()
            ->route('admin.notification-templates.index')
            ->with('success', __('Notification template has been created!'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  NotificationTemplate  $notificationTemplate
     * @return Application|Factory|View|Response
     */
    public function edit(NotificationTemplate $notificationTemplate)
    {
        $this->checkPermission(self::WRITE_PERMISSION);

        return view('admin.notification_templates.edit')->with([
            'template' => $notificationTemplate,
            'placeholders' => NotificationService::availablePlaceholders(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @param  NotificationTemplate  $notificationTemplate
     * @return RedirectResponse
     */
    public function update(Request $request, NotificationTemplate $notificationTemplate)
    {
        $this->checkPermission(self::WRITE_PERMISSION);

        $request->validate([
            'name' => 'required|string|max:191',
            'title' => 'required|string|max:191',
            'content' => 'required|string|max:10000',
        ]);

        $notificationTemplate->update([
            'name' => $request->name,
            'title' => $request->title,
            'content' => $request->content,
        ]);

        return redirect()
            ->route('admin.notification-templates.index')
            ->with('success', __('Notification template has been updated!'));
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  NotificationTemplate  $notificationTemplate
     * @return RedirectResponse
     */
    public function destroy(NotificationTemplate $notificationTemplate)
    {
        $this->checkPermission(self::WRITE_PERMISSION);

        $notificationTemplate->delete();

        return redirect()
            ->back()
            ->with('success', __('Notification template has been removed!'));
    }
}
