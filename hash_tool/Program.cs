using BCrypt.Net;
using Npgsql;

string hash = BCrypt.Net.BCrypt.HashPassword("password123", 10);
Console.WriteLine($"Hash ({hash.Length} chars): {hash}");

// Direct DB update
string connStr = "Host=localhost;Port=5432;Database=doctor_appointment_db_.net;Username=root;Password=root@123";
await using var conn = new NpgsqlConnection(connStr);
await conn.OpenAsync();

await using var cmd = conn.CreateCommand();
cmd.CommandText = $"""
    UPDATE users SET password = '{hash}', is_active = TRUE WHERE email = 'admin@example.com';
    UPDATE doctors SET password = '{hash}', is_available = TRUE;
    UPDATE users SET is_active = TRUE WHERE role = 'patient';
""";
int rows = await cmd.ExecuteNonQueryAsync();
Console.WriteLine($"DB updated successfully. Rows affected: {rows}");
