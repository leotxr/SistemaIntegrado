<?php

namespace Modules\HelpDesk\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\HelpDesk\Entities\Ticket;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\TicketsExport;
use Modules\HelpDesk\Http\Requests\StoreTicketRequest;
use Modules\HelpDesk\Services\CreateTicketService;

class TicketController extends Controller
{

    /**
     * Display a listing of the resource.
     * @return Renderable
     */

    public function index()
    {

        return view('helpdesk::dashboard.dashboard');
    }

    public function guest()
    {
        return view('helpdesk::guest.index');
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        return view('helpdesk::tickets.create');
    }

    public function all()
    {
        return view('helpdesk::tickets.all_tickets');
    }

    public function notifications()
    {
        return view('helpdesk::tickets.unread_notifications');
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(StoreTicketRequest $request, CreateTicketService $ticketService)
    {
        $data = $request->validated();

        $ticketService->createForRequester([
            'title' => $data['ticket_title'],
            'description' => $data['ticket_description'],
            'category_id' => $data['category_id'],
            'sub_category_id' => $data['subcategory_id'],
        ], $request->user(), $data['ticket_files'] ?? []);

        return to_route('helpdesk.guest.index')
            ->with('success', 'Solicitação salva com sucesso!');
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function show($id)
    {
        return view('helpdesk::show');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
        $ticket = Ticket::find($id);
        return view('helpdesk::tickets.edit', compact('ticket'));
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        //
    }

    public function getTicketsByDate(Request $request)
    {
        $data = ['start_date' => $request->initial_date, 'end_date' => $request->final_date];

        $tickets = Ticket::getTicketsByDate($data, $request->type);

        return response()->json($tickets);
    }

    public function exportTicketsByDate(Request $request)
    {
        $data = ['start_date' => $request->initial_date, 'end_date' => $request->final_date];
        return Excel::download(new TicketsExport($data), 'tickets'.now().'.xlsx');
    }
}
