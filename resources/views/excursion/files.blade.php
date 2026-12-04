<x-layouts.app>
    <x-slot:title>Αρχεία Εκδρομής</x-slot:title>

    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="bg-brand text-white px-6 py-4">
            <h3 class="text-xl font-semibold">
                Αρχεία Εκδρομής #{{ $excursion->id }}
                - {{ $excursion->eidos_ekdromis }}
            </h3>
        </div>
        <div class="p-4 sm:p-6">
            <p class="pb-4">Τα παρακάτω αρχεία
                @if ($excursion->isSubmitted())
                    έχουν υποβληθεί στη ΔΔΕ. Δεν είναι δυνατή η προσθήκη ή αλλαγή αρχείων στο σύστημα.
                    Για συμπληρωματικά έγγραφα παρακαλούμε να γίνει αποστολή τους στο κεντρικό email
                    της ΔΔΕ με την ένδειξη ότι πρόκειται για συμπληρωματικά έγγραφα της εκδρομής με
                    αριθμό πρωτοκόλλου
                    {{ $excursion->ar_prot }}/{{ $excursion->submit_datetime->format('d-m-Y') }}.
                @else
                    θα υποβληθούν στη ΔΔΕ (θα λάβουν αριθμό πρωτοκόλλου). Παρακαλούμε σιγουρευτείτε για την ορθότητά
                    τους πριν την υποβολή. Αν χρειάζεται μπορείτε να συμπεριλάβετε κι άλλα αρχεία πατώντας το παρακάτω
                    κουμπί.
                @endif
            </p>
            <!-- File Upload -->
            @unless ($excursion->isSubmitted())
                <div class="my-6">
                    <div class="flex flex-col gap-4" x-data="fileUploader({
                        url: @js(route('excursion.upload-file', $excursion)),
                        csrfToken: @js(csrf_token()),
                    })">
                        <button type="button" class="btn btn-gray self-start" @click="show_dropzone = !show_dropzone"><i
                                class="fas fa-plus"></i> Επιπλέον
                            Αρχεία</button>
                        <p x-show="show_dropzone" x-transition>
                            Προσθέστε αρχεία με το παρακάτω πλαίσιο. Αρχεία με το ίδιο όνομα αντικαθιστούν τα προηγούμενα.
                            Μέγιστο μέγεθος αρχείου 10MB.
                        </p>
                        <div x-show="show_dropzone" x-transition @click="$refs.fileInput.click()"
                            @dragover.prevent="isDragging = true" @dragleave.prevent="isDragging = false"
                            @drop.prevent="handleDrop($event)" :class="{ 'border-brand bg-orange-50': isDragging }"
                            class="cursor-pointer rounded-lg border-2 border-dashed border-gray-300 p-8 text-center hover:border-brand">
                            <input x-ref="fileInput" type="file" multiple class="hidden"
                                accept=".pdf,.doc,.docx,.xls,.xlsx,.txt" @change="handleFiles($event.target.files)" />
                            <i class="fas fa-cloud-arrow-up mb-2 text-3xl text-gray-400"></i>
                            <p>Σύρτε αρχεία εδώ ή πατήστε για επιλογή</p>
                            <p class="mt-1 text-sm text-gray-500">PDF, DOC, DOCX, XLS, XLSX, TXT — έως 10MB ανά αρχείο</p>
                        </div>

                        <div x-show="files.length > 0" x-transition class="space-y-2">
                            <template x-for="(item, index) in files" :key="item.id">
                                <div class="flex items-center justify-between rounded border p-3">
                                    <div class="min-w-0">
                                        <p class="truncate font-medium" x-text="item.file.name"></p>
                                        <p class="text-sm text-gray-500" x-text="formatSize(item.file.size)"></p>
                                    </div>
                                    <button type="button" class="ml-4 text-red-500 hover:text-red-700 cursor-pointer"
                                        :disabled="uploading" @click="removeFile(index)" title="Απομάκρυνση">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </template>
                        </div>

                        <p x-show="error" x-text="error" class="text-sm text-red-600"></p>

                        <button type="button" class="btn btn-success self-start" @click="upload()" x-show="show_dropzone"
                            x-transition :disabled="uploading || files.length === 0">
                            <i class="fas fa-floppy-disk"></i>
                            <span x-text="uploading ? 'Αποθήκευση...' : 'Αποθήκευση'"></span>
                        </button>
                    </div>
                    <hr class="my-6 border-gray-200">
                </div>
            @endunless

            <!-- File List -->
            <div class="mb-6">
                <h4 class="text-lg font-semibold mb-3">Υπάρχοντα Αρχεία</h4>
                @if (count($files) > 0)
                    <div class="overflow-x-auto">
                        <table class="responsive-table w-full border-collapse text-left">
                            <thead>
                                <tr class="bg-gray-100">
                                    <th class="px-4 py-2 border">Όνομα Αρχείου</th>
                                    <th class="px-4 py-2 border">Τύπος</th>
                                    <th class="px-4 py-2 border">Μέγεθος</th>
                                    <th class="px-4 py-2 border">Ενέργειες</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($files as $file)
                                    <tr class="hover:bg-gray-50">
                                        <td class="border px-4 py-2" data-label="Όνομα αρχείου">
                                            {{ $file['original_name'] }}</td>
                                        <td class="border px-4 py-2" data-label="Τύπος">
                                            @if ($file['type'] === 'F')
                                                <span
                                                    class="inline-block bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded-full">(Δημιουργήθηκε
                                                    αυτόματα) Τελικό</span>
                                            @elseif($file['type'] === 'A')
                                                <span
                                                    class="inline-block bg-green-100 text-green-800 text-xs px-2 py-1 rounded-full">(Δημιουργήθηκε
                                                    αυτόματα) Αναμένει
                                                    υποβολή</span>
                                            @else
                                                <span
                                                    class="inline-block bg-gray-100 text-gray-800 text-xs px-2 py-1 rounded-full">Χρήστη</span>
                                            @endif
                                        </td>
                                        <td class="border px-4 py-2" data-label="Μέγεθος">
                                            {{ number_format($file['size'] / 1024, 1) }} KB
                                        </td>
                                        <td class="border px-4 py-2" data-label="Ενέργειες">
                                            <div class="flex gap-4">
                                                <a href="{{ route('excursion.download-file', [$excursion, $file['name']]) }}"
                                                    class="inline-block bg-brand text-white px-3 py-1 rounded text-sm hover:bg-brand-dark"
                                                    title="Λήψη">
                                                    <i class="fas fa-download"></i>
                                                    <span class="sm:hidden">Λήψη</span>
                                                </a>
                                                @if (!in_array($file['type'], ['F', 'A']))
                                                    <form
                                                        action="{{ route('excursion.delete-file', [$excursion, $file['name']]) }}"
                                                        method="POST">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit"
                                                            class="inline-block bg-red-500 text-white px-3 py-1 rounded text-sm hover:bg-red-600"
                                                            onclick="return confirm('Διαγραφή αρχείου;')"
                                                            title="Διαγραφή">
                                                            <i class="fas fa-trash"></i>
                                                            <span class="sm:hidden">Διαγραφή</span>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded">
                        Δεν υπάρχουν αρχεία για αυτή την εκδρομή.
                    </div>
                @endif
            </div>

            <!-- Actions -->
            <hr class="my-6 border-gray-200">
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                <a href="{{ route('excursion.edit', $excursion) }}"
                    class="inline-flex min-h-11 items-center justify-center rounded bg-gray-300 px-4 py-2 text-center text-gray-700 hover:bg-gray-400 sm:w-auto">
                    <i class="fas fa-arrow-left"></i> Επιστροφή
                </a>
                @php
                    $files_count = count($files);
                @endphp
                @unless ($excursion->isSubmitted())
                    <button type="button" command="show-modal" commandfor="submit_excursion"
                        class="btn btn-danger min-h-11 w-full sm:w-auto">Οριστική
                        υποβολή ({{ $files_count }} {{ $files_count === 1 ? 'αρχείο' : 'αρχεία' }}) στη ΔΔΕ</button>
                @endunless
            </div>
        </div>
        <dialog id="submit_excursion" class="m-auto max-w-[calc(100vw-2rem)] rounded-md">
            <div class="font-extrabold bg-gray-300 rounded-t-md px-4 py-2">Επιβεβαίωση</div>
            <div class="p-4 space-y-4">
                <p>Είστε σίγουροι; Δε γίνονται αλλαγές μετά την υποβολή.</p>
                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                    <button class="btn btn-gray" commandfor="submit_excursion" command="close">Όχι</button>
                    <form action="{{ route('excursion.submit', $excursion) }}" method="POST">
                        <button type="submit" class="btn btn-danger">Ναι</button>
                    </form>
                </div>
            </div>
        </dialog>
    </div>
</x-layouts.app>
