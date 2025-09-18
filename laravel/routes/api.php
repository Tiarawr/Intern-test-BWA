<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

Route::middleware('api')->group(function () {

    // Test connection
    Route::get('/test', function () {
        return response()->json([
            'message' => 'Car Washing Booking API is running!',
            'timestamp' => now(),
            'database' => config('database.connections.mysql.database')
        ]);
    });

    // Users endpoints
    Route::prefix('users')->group(function () {

        // Get all users
        Route::get('/', function () {
            $users = DB::table('users')->select('id_user', 'nama', 'email', 'no_hp', 'role', 'dibuat_pada')->get();
            return response()->json([
                'success' => true,
                'data' => $users
            ]);
        });

        // Create user
        Route::post('/', function (Request $request) {
            $data = $request->validate([
                'nama' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'no_hp' => 'nullable|string|max:30',
                'password' => 'required|string|min:6',
                'role' => 'in:cust,staff,manager'
            ]);

            $data['password'] = Hash::make($data['password']);

            $userId = DB::table('users')->insertGetId($data);

            $user = DB::table('users')
                ->select('id_user', 'nama', 'email', 'no_hp', 'role', 'dibuat_pada')
                ->where('id_user', $userId)
                ->first();

            return response()->json([
                'success' => true,
                'message' => 'User created successfully',
                'data' => $user
            ], 201);
        });

        // Get user by ID
        Route::get('/{id}', function ($id) {
            $user = DB::table('users')
                ->select('id_user', 'nama', 'email', 'no_hp', 'role', 'dibuat_pada')
                ->where('id_user', $id)
                ->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $user
            ]);
        });
    });

    // Kendaraan endpoints
    Route::prefix('kendaraan')->group(function () {

        // Get all kendaraan
        Route::get('/', function () {
            $kendaraan = DB::table('kendaraan')->get();
            return response()->json([
                'success' => true,
                'data' => $kendaraan
            ]);
        });

        // Create kendaraan
        Route::post('/', function (Request $request) {
            $data = $request->validate([
                'jenis_kendaraan' => 'required|string|max:255',
                'merek' => 'required|string|max:255',
                'model' => 'required|string|max:255',
                'warna' => 'required|string|max:255',
                'no_polisi' => 'required|string|unique:kendaraan,no_polisi'
            ]);

            $kendaraanId = DB::table('kendaraan')->insertGetId($data);

            $kendaraan = DB::table('kendaraan')->where('id_kendaraan', $kendaraanId)->first();

            return response()->json([
                'success' => true,
                'message' => 'Kendaraan created successfully',
                'data' => $kendaraan
            ], 201);
        });

        // Get kendaraan by ID
        Route::get('/{id}', function ($id) {
            $kendaraan = DB::table('kendaraan')->where('id_kendaraan', $id)->first();

            if (!$kendaraan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kendaraan not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $kendaraan
            ]);
        });
    });

    // Layanan endpoints
    Route::prefix('layanan')->group(function () {

        // Get all layanan
        Route::get('/', function () {
            $layanan = DB::table('layanan')->get();
            return response()->json([
                'success' => true,
                'data' => $layanan
            ]);
        });

        // Create layanan
        Route::post('/', function (Request $request) {
            $data = $request->validate([
                'nama_layanan' => 'required|string|max:255',
                'deskripsi' => 'nullable|string',
                'durasi_menit' => 'required|integer|min:1',
                'harga_dasar' => 'required|numeric|min:0'
            ]);

            $layananId = DB::table('layanan')->insertGetId($data);

            $layanan = DB::table('layanan')->where('id_layanan', $layananId)->first();

            return response()->json([
                'success' => true,
                'message' => 'Layanan created successfully',
                'data' => $layanan
            ], 201);
        });

        // Get layanan by ID
        Route::get('/{id}', function ($id) {
            $layanan = DB::table('layanan')->where('id_layanan', $id)->first();

            if (!$layanan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Layanan not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $layanan
            ]);
        });
    });

    // Bookings endpoints
    Route::prefix('bookings')->group(function () {

        // Get all bookings with related data
        Route::get('/', function () {
            $bookings = DB::table('bookings')
                ->join('users', 'bookings.id_user', '=', 'users.id_user')
                ->join('kendaraan', 'bookings.id_kendaraan', '=', 'kendaraan.id_kendaraan')
                ->join('layanan', 'bookings.id_layanan', '=', 'layanan.id_layanan')
                ->select(
                    'bookings.*',
                    'users.nama as nama_user',
                    'users.email as email_user',
                    'kendaraan.jenis_kendaraan',
                    'kendaraan.merek',
                    'kendaraan.model',
                    'kendaraan.no_polisi',
                    'layanan.nama_layanan',
                    'layanan.durasi_menit',
                    'layanan.harga_dasar'
                )
                ->orderBy('bookings.waktu_mulai', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $bookings
            ]);
        });

        // Create booking
        Route::post('/', function (Request $request) {
            $data = $request->validate([
                'id_user' => 'required|exists:users,id_user',
                'id_kendaraan' => 'required|exists:kendaraan,id_kendaraan',
                'id_layanan' => 'required|exists:layanan,id_layanan',
                'waktu_mulai' => 'required|date',
                'waktu_selesai' => 'required|date|after:waktu_mulai',
                'catatan' => 'nullable|string',
                'total_harga' => 'required|numeric|min:0',
                'status_pemesanan' => 'in:pending,confirmed,in_progress,completed,cancelled'
            ]);

            try {
                $bookingId = DB::table('bookings')->insertGetId($data);

                $booking = DB::table('bookings')
                    ->join('users', 'bookings.id_user', '=', 'users.id_user')
                    ->join('kendaraan', 'bookings.id_kendaraan', '=', 'kendaraan.id_kendaraan')
                    ->join('layanan', 'bookings.id_layanan', '=', 'layanan.id_layanan')
                    ->select(
                        'bookings.*',
                        'users.nama as nama_user',
                        'users.email as email_user',
                        'kendaraan.jenis_kendaraan',
                        'kendaraan.merek',
                        'kendaraan.model',
                        'kendaraan.no_polisi',
                        'layanan.nama_layanan',
                        'layanan.durasi_menit',
                        'layanan.harga_dasar'
                    )
                    ->where('bookings.id_booking', $bookingId)
                    ->first();

                return response()->json([
                    'success' => true,
                    'message' => 'Booking created successfully',
                    'data' => $booking
                ], 201);
            } catch (\Exception $e) {
                if (str_contains($e->getMessage(), 'Duplicate entry')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'User already has a booking at this time'
                    ], 409);
                }

                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create booking: ' . $e->getMessage()
                ], 500);
            }
        });

        // Get booking by ID
        Route::get('/{id}', function ($id) {
            $booking = DB::table('bookings')
                ->join('users', 'bookings.id_user', '=', 'users.id_user')
                ->join('kendaraan', 'bookings.id_kendaraan', '=', 'kendaraan.id_kendaraan')
                ->join('layanan', 'bookings.id_layanan', '=', 'layanan.id_layanan')
                ->select(
                    'bookings.*',
                    'users.nama as nama_user',
                    'users.email as email_user',
                    'kendaraan.jenis_kendaraan',
                    'kendaraan.merek',
                    'kendaraan.model',
                    'kendaraan.no_polisi',
                    'layanan.nama_layanan',
                    'layanan.durasi_menit',
                    'layanan.harga_dasar'
                )
                ->where('bookings.id_booking', $id)
                ->first();

            if (!$booking) {
                return response()->json([
                    'success' => false,
                    'message' => 'Booking not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $booking
            ]);
        });

        // Update booking status
        Route::patch('/{id}/status', function (Request $request, $id) {
            $data = $request->validate([
                'status_pemesanan' => 'required|in:pending,confirmed,in_progress,completed,cancelled'
            ]);

            $updated = DB::table('bookings')
                ->where('id_booking', $id)
                ->update($data);

            if (!$updated) {
                return response()->json([
                    'success' => false,
                    'message' => 'Booking not found'
                ], 404);
            }

            $booking = DB::table('bookings')
                ->join('users', 'bookings.id_user', '=', 'users.id_user')
                ->join('kendaraan', 'bookings.id_kendaraan', '=', 'kendaraan.id_kendaraan')
                ->join('layanan', 'bookings.id_layanan', '=', 'layanan.id_layanan')
                ->select(
                    'bookings.*',
                    'users.nama as nama_user',
                    'users.email as email_user',
                    'kendaraan.jenis_kendaraan',
                    'kendaraan.merek',
                    'kendaraan.model',
                    'kendaraan.no_polisi',
                    'layanan.nama_layanan',
                    'layanan.durasi_menit',
                    'layanan.harga_dasar'
                )
                ->where('bookings.id_booking', $id)
                ->first();

            return response()->json([
                'success' => true,
                'message' => 'Booking status updated successfully',
                'data' => $booking
            ]);
        });
    });

    // Pembayaran endpoints
    Route::prefix('pembayaran')->group(function () {

        // Get all pembayaran with booking data
        Route::get('/', function () {
            $pembayaran = DB::table('pembayaran')
                ->join('bookings', 'pembayaran.id_booking', '=', 'bookings.id_booking')
                ->join('users', 'bookings.id_user', '=', 'users.id_user')
                ->select(
                    'pembayaran.*',
                    'bookings.waktu_mulai',
                    'bookings.total_harga as total_booking',
                    'users.nama as nama_user'
                )
                ->orderBy('pembayaran.dibuat_pada', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $pembayaran
            ]);
        });

        // Create pembayaran
        Route::post('/', function (Request $request) {
            $data = $request->validate([
                'id_booking' => 'required|exists:bookings,id_booking',
                'metode_pembayaran' => 'required|string|max:255',
                'jumlah_bayar' => 'required|numeric|min:0',
                'status_bayar' => 'in:pending,paid,failed,refunded'
            ]);

            $pembayaranId = DB::table('pembayaran')->insertGetId($data);

            $pembayaran = DB::table('pembayaran')
                ->join('bookings', 'pembayaran.id_booking', '=', 'bookings.id_booking')
                ->join('users', 'bookings.id_user', '=', 'users.id_user')
                ->select(
                    'pembayaran.*',
                    'bookings.waktu_mulai',
                    'bookings.total_harga as total_booking',
                    'users.nama as nama_user'
                )
                ->where('pembayaran.id_pembayaran', $pembayaranId)
                ->first();

            return response()->json([
                'success' => true,
                'message' => 'Pembayaran created successfully',
                'data' => $pembayaran
            ], 201);
        });

        // Get pembayaran by ID
        Route::get('/{id}', function ($id) {
            $pembayaran = DB::table('pembayaran')
                ->join('bookings', 'pembayaran.id_booking', '=', 'bookings.id_booking')
                ->join('users', 'bookings.id_user', '=', 'users.id_user')
                ->select(
                    'pembayaran.*',
                    'bookings.waktu_mulai',
                    'bookings.total_harga as total_booking',
                    'users.nama as nama_user'
                )
                ->where('pembayaran.id_pembayaran', $id)
                ->first();

            if (!$pembayaran) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pembayaran not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $pembayaran
            ]);
        });

        // Update pembayaran status
        Route::patch('/{id}/status', function (Request $request, $id) {
            $data = $request->validate([
                'status_bayar' => 'required|in:pending,paid,failed,refunded'
            ]);

            $updated = DB::table('pembayaran')
                ->where('id_pembayaran', $id)
                ->update($data);

            if (!$updated) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pembayaran not found'
                ], 404);
            }

            $pembayaran = DB::table('pembayaran')
                ->join('bookings', 'pembayaran.id_booking', '=', 'bookings.id_booking')
                ->join('users', 'bookings.id_user', '=', 'users.id_user')
                ->select(
                    'pembayaran.*',
                    'bookings.waktu_mulai',
                    'bookings.total_harga as total_booking',
                    'users.nama as nama_user'
                )
                ->where('pembayaran.id_pembayaran', $id)
                ->first();

            return response()->json([
                'success' => true,
                'message' => 'Pembayaran status updated successfully',
                'data' => $pembayaran
            ]);
        });
    });

    // Get bookings by user
    Route::get('/users/{userId}/bookings', function ($userId) {
        $user = DB::table('users')->where('id_user', $userId)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }

        $bookings = DB::table('bookings')
            ->join('kendaraan', 'bookings.id_kendaraan', '=', 'kendaraan.id_kendaraan')
            ->join('layanan', 'bookings.id_layanan', '=', 'layanan.id_layanan')
            ->select(
                'bookings.*',
                'kendaraan.jenis_kendaraan',
                'kendaraan.merek',
                'kendaraan.model',
                'kendaraan.no_polisi',
                'layanan.nama_layanan',
                'layanan.durasi_menit'
            )
            ->where('bookings.id_user', $userId)
            ->orderBy('waktu_mulai', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $user,
                'bookings' => $bookings
            ]
        ]);
    });

    // Get pembayaran by booking
    Route::get('/bookings/{bookingId}/pembayaran', function ($bookingId) {
        $booking = DB::table('bookings')->where('id_booking', $bookingId)->first();

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found'
            ], 404);
        }

        $pembayaran = DB::table('pembayaran')
            ->where('id_booking', $bookingId)
            ->orderBy('dibuat_pada', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'booking' => $booking,
                'pembayaran' => $pembayaran
            ]
        ]);
    });
});
