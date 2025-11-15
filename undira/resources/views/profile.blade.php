<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <table class="min-w-full divide-y divide-gray-200 border border-gray-300">
                        <thead class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                            <tr>
                                <th scope="col" class="px-6 py-4 whitespace-nowrap border border-gray-300">
                                    ID
                                </th>
                                <th scope="col" class="px-6 py-4 whitespace-nowrap border border-gray-300">
                                    Name
                                </th>
                                <th scope="col" class="px-6 py-4 whitespace-nowrap border border-gray-300">
                                    Email
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                            @foreach ($users as $user)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap border border-gray-300">
                                        {{ $user->id }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap border border-gray-300">
                                        {{ $user->name }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap border border-gray-300">
                                        {{ $user->email }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- CSV Import/Export Section --}}
            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <div class="max-w-xl">
                    <section>
                        <header>
                            <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                                {{ __('Bulk User Management') }}
                            </h2>

                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                {{ __('Upload or download user data in CSV format. The CSV for upload should contain "name" and "email" columns.') }}
                            </p>
                        </header>

                        {{-- Session Status for CSV Upload --}}
                        @if (session('status') === 'csv-success')
                            <p
                                x-data="{ show: true }"
                                x-show="show"
                                x-transition
                                x-init="setTimeout(() => show = false, 2000)"
                                class="text-sm mt-4 text-green-600 dark:text-green-400"
                            >{{ __('CSV file uploaded and processed successfully.') }}</p>
                        @elseif (session('status') === 'csv-error')
                            <p
                                x-data="{ show: true }"
                                x-show="show"
                                x-transition
                                x-init="setTimeout(() => show = false, 3000)"
                                class="text-sm mt-4 text-red-600 dark:text-red-400"
                            >{{ __('An error occurred while processing the CSV file. Please check the file format and try again.') }}</p>
                        @endif
                        
                        @if ($errors->has('csv_file'))
                            <p class="text-sm mt-4 text-red-600 dark:text-red-400">{{ $errors->first('csv_file') }}</p>
                        @endif


                        <form method="POST" action="{{ route('profile.upload.csv') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
                            @csrf

                            <div>
                                <x-input-label for="csv_file" :value="__('Upload Users CSV')" />
                                <input id="csv_file" name="csv_file" type="file" class="mt-1 block w-full" required />
                            </div>

                            <div class="flex items-center gap-4">
                                <x-primary-button>{{ __('Upload File') }}</x-primary-button>
                            </div>
                        </form>

                        <div class="mt-6">
                             <a href="{{ route('profile.download.csv') }}">
                                <x-secondary-button>
                                    {{ __('Download Users as CSV') }}
                                </x-secondary-button>
                            </a>
                        </div>

                    </section>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
