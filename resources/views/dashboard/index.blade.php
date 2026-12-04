<x-layouts.app>
    <x-slot:title>
        Αρχική - Εκδρομές
    </x-slot:title>

    <div class="overflow-hidden rounded-md border border-gray-200 bg-white">
        <div class="bg-brand px-5 py-4 text-white sm:px-6">
            <h1 class="text-xl font-semibold">
                Λίστα Εκδρομών - {{ $currentYear->sxoliko_etos }}
            </h1>
        </div>
        <div class="space-y-4 p-4 sm:p-6">
            <div id="schoolExcursionsList" data-excursion-list data-role="school" data-url="{{ $apiUrl }}"
                aria-busy="true">
                <div class="grid gap-3 rounded-md border border-gray-200 bg-white p-4 sm:grid-cols-2 md:grid-cols-4">
                    <label class="grid gap-1 text-sm font-medium text-gray-700 md:col-span-2">
                        Αναζήτηση
                        <input type="search" data-search maxlength="200"
                            class="w-full rounded border border-gray-300 px-3 py-2 font-normal text-gray-900 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                            placeholder="Αναζήτηση εκδρομών">
                    </label>
                    <label class="grid gap-1 text-sm font-medium text-gray-700">
                        Ταξινόμηση
                        <select data-sort
                            class="w-full rounded border border-gray-300 bg-white px-3 py-2 font-normal text-gray-900 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"></select>
                    </label>
                    <label class="grid gap-1 text-sm font-medium text-gray-700">
                        Κατεύθυνση
                        <select data-direction
                            class="w-full rounded border border-gray-300 bg-white px-3 py-2 font-normal text-gray-900 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                            <option value="asc">Αύξουσα</option>
                            <option value="desc" selected>Φθίνουσα</option>
                        </select>
                    </label>
                    <label class="grid gap-1 text-sm font-medium text-gray-700">
                        Ανά σελίδα
                        <select data-page-size
                            class="w-full rounded border border-gray-300 bg-white px-3 py-2 font-normal text-gray-900 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                            <option value="10">10</option>
                            <option value="20">20</option>
                            <option value="30">30</option>
                            <option value="50">50</option>
                        </select>
                    </label>
                </div>

                <p data-list-status role="status" aria-live="polite" class="py-4 text-sm text-gray-600">Φόρτωση
                    εκδρομών...</p>
                <div data-cards class="grid gap-3 md:hidden" aria-label="Λίστα εκδρομών"></div>
                <div class="hidden overflow-x-auto rounded-md border border-gray-200 bg-white md:block">
                    <table class="w-full text-left text-sm" aria-label="Λίστα εκδρομών">
                        <thead class="border-b border-gray-200 bg-gray-50 text-xs font-semibold text-gray-600">
                            <tr data-table-head></tr>
                        </thead>
                        <tbody data-table-body class="divide-y divide-gray-100"></tbody>
                    </table>
                </div>
                <nav aria-label="Σελιδοποίηση εκδρομών" class="flex flex-wrap items-center justify-between gap-3 py-4">
                    <span data-page-summary class="text-sm text-gray-600" aria-live="polite"></span>
                    <div class="flex items-center gap-2">
                        <button type="button" data-page-first title="Πρώτη σελίδα" aria-label="Πρώτη σελίδα"
                            class="grid size-10 place-items-center rounded border border-gray-300 bg-white text-gray-700 disabled:opacity-40 cursor-pointer"><i
                                class="fa-solid fa-angles-left" aria-hidden="true"></i></button>
                        <button type="button" data-page-previous title="Προηγούμενη σελίδα"
                            aria-label="Προηγούμενη σελίδα"
                            class="grid size-10 place-items-center rounded border border-gray-300 bg-white text-gray-700 disabled:opacity-40 cursor-pointer"><i
                                class="fa-solid fa-angle-left" aria-hidden="true"></i></button>
                        <div data-page-numbers role="group" aria-label="Αριθμοί σελίδων"
                            class="hidden items-center gap-1 md:flex"></div>
                        <button type="button" data-page-next title="Επόμενη σελίδα" aria-label="Επόμενη σελίδα"
                            class="grid size-10 place-items-center rounded border border-gray-300 bg-white text-gray-700 disabled:opacity-40 cursor-pointer"><i
                                class="fa-solid fa-angle-right" aria-hidden="true"></i></button>
                        <button type="button" data-page-last title="Τελευταία σελίδα" aria-label="Τελευταία σελίδα"
                            class="grid size-10 place-items-center rounded border border-gray-300 bg-white text-gray-700 disabled:opacity-40 cursor-pointer"><i
                                class="fa-solid fa-angles-right" aria-hidden="true"></i></button>
                    </div>
                </nav>
            </div>
        </div>
    </div>
    <a href="{{ route('excursion.create') }}" aria-label="Νέα εκδρομή" title="Νέα εκδρομή"
        class="fixed right-4 bottom-4 grid size-12 place-items-center rounded-full border-2 border-white bg-green-600 text-xl text-white shadow-lg hover:bg-green-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700 md:hidden"><i
            class="fa-solid fa-plus" aria-hidden="true"></i></a>
</x-layouts.app>
