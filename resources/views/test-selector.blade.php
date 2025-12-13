<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Runner</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-4xl mx-auto bg-white rounded-lg shadow-md overflow-hidden">
            <div class="bg-blue-600 text-white px-6 py-4">
                <h1 class="text-2xl font-bold">Test Runner</h1>
                <p class="text-blue-100">Select and run test modules</p>
            </div>
            
            <div class="p-6">
                <div class="mb-6">
                    <button id="runAllTests" 
                            class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg flex items-center">
                        <i class="fas fa-play-circle mr-2"></i> Run All Tests
                    </button>
                </div>

                <div class="mb-6">
                    <h2 class="text-xl font-semibold mb-3 text-gray-700">Available Test Modules</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4" id="testModules">
                        @foreach($testModules as $module)
                        <div class="test-module bg-white border border-gray-200 rounded-lg p-4 shadow-sm hover:shadow-md transition-shadow">
                            <div class="flex justify-between items-center">
                                <h3 class="font-medium text-gray-800">{{ $module }}</h3>
                                <button class="run-test-btn bg-blue-600 hover:bg-blue-700 text-white text-sm py-1 px-3 rounded" 
                                        data-module="{{ $module }}">
                                    <i class="fas fa-play mr-1"></i> Run
                                </button>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Test Output Modal -->
    <div id="testOutputModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full max-h-screen overflow-hidden">
                <div class="bg-gray-800 text-white px-6 py-4 flex justify-between items-center">
                    <h3 class="text-lg font-semibold" id="modalTitle">Test Output</h3>
                    <button id="closeModal" class="text-gray-300 hover:text-white">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                <div class="p-6">
                    <div id="modalContent" class="bg-black text-green-400 p-4 rounded-lg font-mono text-sm overflow-auto max-h-96">
                        <!-- Test output will be displayed here -->
                    </div>
                </div>
                <div class="bg-gray-100 px-6 py-3 flex justify-end">
                    <button id="closeModalBtn" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Run all tests
            $('#runAllTests').click(function() {
                const $btn = $(this);
                const $modal = $('#testOutputModal');
                const $modalContent = $('#modalContent');
                const $modalTitle = $('#modalTitle');
                
                // Show modal with loading message
                $modalTitle.text('Running All Tests...');
                $modalContent.html('<div class="p-4 text-yellow-400">Running all tests, please wait...</div>');
                $modal.removeClass('hidden');
                
                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i> Running...');
                
                $.ajax({
                    url: '{{ route("test-runner.run-all") }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        $modalTitle.text('All Tests Output');
                        if (response.success) {
                            $modalContent.html(formatOutput(response.output));
                        } else {
                            $modalContent.html('<div class="text-red-500">' + (response.message || 'Error occurred') + '</div>');
                            if (response.output) {
                                $modalContent.append('<div class="mt-2 p-2 bg-gray-800 rounded">' + formatOutput(response.output) + '</div>');
                            }
                        }
                    },
                    error: function(xhr) {
                        $modalTitle.text('Error Running Tests');
                        const error = xhr.responseJSON || {};
                        $modalContent.html('<div class="text-red-500">' + (error.message || 'An error occurred while running tests') + '</div>');
                    },
                    complete: function() {
                        $btn.prop('disabled', false).html('<i class="fas fa-play-circle mr-2"></i> Run All Tests');
                    }
                });
            });

            // Run individual test
            $('.run-test-btn').click(function() {
                const $btn = $(this);
                const module = $btn.data('module');
                const $modal = $('#testOutputModal');
                const $modalContent = $('#modalContent');
                const $modalTitle = $('#modalTitle');
                
                // Show modal with loading message
                $modalTitle.text('Running ' + module + ' Tests...');
                $modalContent.html('<div class="p-4 text-yellow-400">Running tests, please wait...</div>');
                $modal.removeClass('hidden');
                
                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Running');
                
                $.ajax({
                    url: '{{ route("test-runner.run") }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        module: module
                    },
                    success: function(response) {
                        $modalTitle.text(module + ' Test Output');
                        if (response.success) {
                            $modalContent.html(formatOutput(response.output));
                        } else {
                            $modalContent.html('<div class="text-red-500">' + (response.message || 'Error occurred') + '</div>');
                            if (response.output) {
                                $modalContent.append('<div class="mt-2 p-2 bg-gray-100 rounded">' + formatOutput(response.output) + '</div>');
                            }
                        }
                    },
                    error: function(xhr) {
                        $modalTitle.text('Error Running ' + module);
                        const error = xhr.responseJSON || {};
                        $modalContent.html('<div class="text-red-500">' + (error.message || 'An error occurred') + '</div>');
                    },
                    complete: function() {
                        $btn.prop('disabled', false).html('<i class="fas fa-play mr-1"></i> Run');
                    }
                });
            });

            // Format console output for HTML
            function formatOutput(text) {
                if (!text) return '';
                
                // Convert ANSI color codes to HTML
                text = text
                    .replace(/\x1b\[0m/g, '</span>')
                    .replace(/\x1b\[1m/g, '<span style="font-weight: bold">')
                    .replace(/\x1b\[31m/g, '<span style="color: #ef4444">') // Red
                    .replace(/\x1b\[32m/g, '<span style="color: #10b981">') // Green
                    .replace(/\x1b\[33m/g, '<span style="color: #f59e0b">') // Yellow
                    .replace(/\x1b\[34m/g, '<span style="color: #3b82f6">') // Blue
                    .replace(/\x1b\[35m/g, '<span style="color: #8b5cf6">') // Magenta
                    .replace(/\x1b\[36m/g, '<span style="color: #06b6d4">') // Cyan
                    .replace(/\n/g, '<br>')
                    .replace(/ /g, '&nbsp;');
                    
                return text;
            }

            // Modal close handlers
            $('#closeModal, #closeModalBtn').click(function() {
                $('#testOutputModal').addClass('hidden');
            });

            // Close modal on escape key
            $(document).keydown(function(e) {
                if (e.key === 'Escape') {
                    $('#testOutputModal').addClass('hidden');
                }
            });

            // Close modal on background click
            $('#testOutputModal').click(function(e) {
                if (e.target === this) {
                    $(this).addClass('hidden');
                }
            });
        });
    </script>
</body>
</html>
