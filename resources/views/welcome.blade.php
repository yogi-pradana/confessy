<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Laravel') }}</title>
    
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 text-white min-h-screen flex items-center justify-center">
    <div class="w-full max-w-4xl px-6 lg:px-8 py-12">
        <main class="bg-[#071540] rounded-lg p-12 text-center shadow-lg">
            <h1 class="text-5xl font-semibold mb-6">Welcome to Confesy</h1>
            <p class="text-white/80 mb-8">Share your secrets anonymously, get replies, and connect — safely and privately.</p>

            <div class="flex items-center justify-center gap-4">
                <button id="heroLogin" class="px-6 py-3 bg-white text-[#071540] rounded font-medium hover:bg-gray-100 transition">Log in</button>
                <button id="heroRegister" class="px-6 py-3 bg-transparent text-white border border-white rounded font-medium hover:bg-white/10 transition">Register</button>
            </div>
        </main>
    </div>

    <!-- Login Modal -->
    <div id="loginModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-md relative">
            <h2 class="text-xl font-semibold text-[#071540] mb-4">Log in</h2>
            <form id="loginForm" class="space-y-4">
                <div>
                    <label class="block text-sm text-[#071540] mb-1">Email</label>
                    <input type="email" name="email" required class="w-full border border-gray-300 rounded px-3 py-2 text-[#071540] focus:outline-none focus:ring-2 focus:ring-[#071540]" />
                </div>
                <div>
                    <label class="block text-sm text-[#071540] mb-1">Password</label>
                    <input type="password" name="password" required class="w-full border border-gray-300 rounded px-3 py-2 text-[#071540] focus:outline-none focus:ring-2 focus:ring-[#071540]" />
                </div>
                <div id="loginError" class="text-red-600 text-sm hidden"></div>
                <div class="flex justify-end gap-2">
                    <button type="button" id="loginCancel" class="px-4 py-2 bg-gray-200 text-[#071540] rounded hover:bg-gray-300">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-[#071540] text-white rounded hover:bg-[#071540]/90">Log in</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Register Modal -->
    <div id="registerModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-md">
            <h2 class="text-xl font-semibold text-[#071540] mb-4">Register</h2>
            <form id="registerForm" class="space-y-4">
                <div>
                    <label class="block text-sm text-[#071540] mb-1">Name</label>
                    <input type="text" name="name" required class="w-full border border-gray-300 rounded px-3 py-2 text-[#071540] focus:outline-none focus:ring-2 focus:ring-[#071540]" />
                </div>
                <div>
                    <label class="block text-sm text-[#071540] mb-1">Email</label>
                    <input type="email" name="email" required class="w-full border border-gray-300 rounded px-3 py-2 text-[#071540] focus:outline-none focus:ring-2 focus:ring-[#071540]" />
                </div>
                <div>
                    <label class="block text-sm text-[#071540] mb-1">Password</label>
                    <input type="password" name="password" required minlength="6" class="w-full border border-gray-300 rounded px-3 py-2 text-[#071540] focus:outline-none focus:ring-2 focus:ring-[#071540]" />
                </div>
                <div id="registerError" class="text-red-600 text-sm hidden"></div>
                <div class="flex justify-end gap-2">
                    <button type="button" id="registerCancel" class="px-4 py-2 bg-gray-200 text-[#071540] rounded hover:bg-gray-300">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-[#071540] text-white rounded hover:bg-[#071540]/90">Register</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const API_BASE = '{{ url("/api") }}';
        
        function showModal(modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
        
        function hideModal(modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        // Modal controls
        const loginModal = document.getElementById('loginModal');
        const registerModal = document.getElementById('registerModal');
        
        document.getElementById('heroLogin').addEventListener('click', () => showModal(loginModal));
        document.getElementById('heroRegister').addEventListener('click', () => showModal(registerModal));
        document.getElementById('loginCancel').addEventListener('click', () => hideModal(loginModal));
        document.getElementById('registerCancel').addEventListener('click', () => hideModal(registerModal));

        // Login handler
        document.getElementById('loginForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = e.target.querySelector('[type="submit"]');
            const errorDiv = document.getElementById('loginError');
            
            submitBtn.disabled = true;
            submitBtn.textContent = 'Logging in...';
            errorDiv.classList.add('hidden');
            
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData);
            
            try {
                const response = await fetch(`${API_BASE}/login`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                if (response.ok && result.token) {
                    // Simpan token
                    localStorage.setItem('confesy_api_token', result.token);
                    
                    // Redirect ke dashboard
                    window.location.href = '/dashboard';
                } else {
                    errorDiv.textContent = result.message || 'Login failed. Check your credentials.';
                    errorDiv.classList.remove('hidden');
                }
            } catch (error) {
                errorDiv.textContent = 'Network error. Please try again.';
                errorDiv.classList.remove('hidden');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Log in';
            }
        });

        // Register handler
        document.getElementById('registerForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = e.target.querySelector('[type="submit"]');
            const errorDiv = document.getElementById('registerError');
            
            submitBtn.disabled = true;
            submitBtn.textContent = 'Registering...';
            errorDiv.classList.add('hidden');
            
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData);
            
            try {
                const response = await fetch(`${API_BASE}/register`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                if (response.ok && result.token) {
                    // Simpan token
                    localStorage.setItem('confesy_api_token', result.token);
                    
                    // Redirect ke dashboard
                    window.location.href = '/dashboard';
                } else {
                    // Handle validation errors
                    if (result.errors) {
                        const errorMessages = Object.values(result.errors).flat().join(', ');
                        errorDiv.textContent = errorMessages;
                    } else {
                        errorDiv.textContent = result.message || 'Registration failed.';
                    }
                    errorDiv.classList.remove('hidden');
                }
            } catch (error) {
                errorDiv.textContent = 'Network error. Please try again.';
                errorDiv.classList.remove('hidden');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Register';
            }
        });
    </script>
</body>
</html>