using System.Text;
using DoctorAppointmentAPI.Data;
using DoctorAppointmentAPI.Helpers;
using DoctorAppointmentAPI.Services;
using Microsoft.AspNetCore.Authentication.JwtBearer;
using Microsoft.EntityFrameworkCore;
using Microsoft.IdentityModel.Tokens;

var builder = WebApplication.CreateBuilder(args);

// Add services to the container.
builder.Services.AddControllers();

// EF Core with Npgsql
builder.Services.AddDbContext<AppDbContext>(options =>
    options.UseNpgsql(builder.Configuration.GetConnectionString("DefaultConnection")));

// DI for services
builder.Services.AddScoped<IJwtService, JwtService>();
builder.Services.AddScoped<IPasswordHasher, PasswordHasher>();

// JWT Authentication
var jwtSettings = builder.Configuration.GetSection("Jwt");
var key = Encoding.UTF8.GetBytes(jwtSettings["Key"]!);

builder.Services.AddAuthentication(options =>
{
    options.DefaultAuthenticateScheme = JwtBearerDefaults.AuthenticationScheme;
    options.DefaultChallengeScheme = JwtBearerDefaults.AuthenticationScheme;
})
.AddJwtBearer(options =>
{
    options.RequireHttpsMetadata = false; // Disable for local dev
    options.SaveToken = true;
    options.TokenValidationParameters = new TokenValidationParameters
    {
        ValidateIssuer = true,
        ValidateAudience = true,
        ValidateLifetime = true,
        ValidateIssuerSigningKey = true,
        ValidIssuer = jwtSettings["Issuer"],
        ValidAudience = jwtSettings["Audience"],
        IssuerSigningKey = new SymmetricSecurityKey(key)
    };
});

// Authorization Policies
builder.Services.AddAuthorization(options =>
{
    options.AddPolicy("AdminOnly", policy => policy.RequireRole("admin"));
    options.AddPolicy("DoctorOnly", policy => policy.RequireClaim("user_type", "doctor"));
    options.AddPolicy("PatientOnly", policy => policy.RequireRole("patient"));
});

// CORS
builder.Services.AddCors(options =>
{
    options.AddPolicy("AllowFrontend", policy =>
    {
        var origins = builder.Configuration.GetSection("Cors:AllowedOrigins").Get<string[]>() ?? Array.Empty<string>();
        policy.WithOrigins(origins)
              .AllowAnyHeader()
              .AllowAnyMethod()
              .AllowCredentials();
    });
});

var app = builder.Build();

// TEMPORARY: Ensure DB reaches state in update_schema.sql (Passwords and new tables)
using (var scope = app.Services.CreateScope())
{
    var context = scope.ServiceProvider.GetRequiredService<AppDbContext>();
    var conn = context.Database.GetDbConnection();
    await conn.OpenAsync();
    using (var cmd = conn.CreateCommand())
    {
        cmd.CommandText = @"
            -- Create tables if not exist
            CREATE TABLE IF NOT EXISTS prescriptions (
                prescription_id SERIAL PRIMARY KEY,
                appointment_id INT NOT NULL REFERENCES appointments(appointment_id) ON DELETE CASCADE,
                medication_name VARCHAR(255) NOT NULL,
                dosage VARCHAR(100),
                frequency VARCHAR(100),
                duration VARCHAR(100),
                instructions TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS medical_records (
                record_id SERIAL PRIMARY KEY,
                patient_id INT NOT NULL REFERENCES users(user_id) ON DELETE CASCADE,
                doctor_id INT NOT NULL REFERENCES doctors(doctor_id) ON DELETE CASCADE,
                diagnosis TEXT NOT NULL,
                treatment TEXT,
                lab_results TEXT,
                notes TEXT,
                visit_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
            UPDATE users SET password = '$2a$12$DZOZpY6M8v1t8I9q5y2jOeXbI3mGz1sR9K4fV8uLq8k0N1W2m3n4o', is_active = TRUE WHERE email = 'admin@example.com';
            UPDATE doctors SET password = '$2a$12$DZOZpY6M8v1t8I9q5y2jOeXbI3mGz1sR9K4fV8uLq8k0N1W2m3n4o', is_available = TRUE;
            UPDATE users SET is_active = TRUE WHERE role = 'patient';
        ";
        await cmd.ExecuteNonQueryAsync();
    }
}

// Configure the HTTP request pipeline.
app.UseCors("AllowFrontend");

app.UseDefaultFiles();
app.UseStaticFiles();

app.UseAuthentication();
app.UseAuthorization();

app.MapControllers();

app.Run();
