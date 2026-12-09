<x-layout>
    <div class="mx-auto px-5 pt-1 mb-4">
        <!-- Header -->
        <div class="flex justify-between items-center mb-4">
            <h1 class="font-semibold text-gray-800">Activity Log</h1>
        </div>

        <div class="bg-white rounded-3xl p-6">
            <table id="logs-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th>Performed By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="p-2" data-order="{{ $log->performed_at->timestamp }}">{{ $log->performed_at->format('d M Y - g:i A') }}</td>
                            <td class="p-2">{{strtoupper($log->action)}}</td>
                            <td class="p-2">{{$log->description}}</td>
                            <td class="p-2">
                                {{ $log->performerName() }}
                                @if($log->hasOffSystemSignatory())
                                    <span class="ml-1 text-xs bg-slate-100 text-slate-700 px-2 py-0.5 rounded-full whitespace-nowrap">no OnePage account</span>
                                @endif
                                @if($log->isRecorded())
                                    {{-- Done before OnePage; whoever registered the document entered it. --}}
                                    <span class="ml-1 text-xs bg-slate-100 text-slate-700 px-2 py-0.5 rounded-full whitespace-nowrap">
                                        recorded by {{ $log->recordedBy?->first_name }} {{ $log->recordedBy?->last_name }} on {{ $log->created_at->format('d M Y') }}
                                    </span>
                                @endif
                                @if($log->acting_as_consultant)
                                    <span class="ml-1 text-xs bg-amber-100 text-amber-800 px-2 py-0.5 rounded-full whitespace-nowrap">
                                        via consultant &mdash; {{ $log->homeCompany->name ?? 'FCU' }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center p-2">No Logs Available</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    
    <x-slot:scripts>
    <script>
        let table = new DataTable('#logs-table', {
            order: [[0, 'desc']],
            "autoWidth": false,
            "responsive": true,
            language: {
                lengthMenu: 'Show _MENU_ rows'
            },
        });
    </script>
    </x-slot:scripts>
</x-layout>