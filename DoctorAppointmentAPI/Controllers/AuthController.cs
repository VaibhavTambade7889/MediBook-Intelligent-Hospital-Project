using DoctorAppointmentAPI.Data;
using DoctorAppointmentAPI.Helpers;
using DoctorAppointmentAPI.Models.DTOs;
using DoctorAppointmentAPI.Models.Entities;
using DoctorAppointmentAPI.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace DoctorAppointmentAPI.Controllers;

[ApiController]
[Route("api/[controller]")]
public class AuthController : ControllerBase
{
    private readonly AppDbContext _context;
    private readonly IJwtService _jwtService;
    private readonly IPasswordHasher _passwordHasher;
    public AuthController(AppDbContext context, IJwtService jwtService, IPasswordHasher passwordHasher)
    {
        _context = context;
        _jwtService = jwtService;
        _passwordHasher = passwordHasher;
    }

    [HttpPost("login")]
    public async Task<IActionResult> Login([FromBody] LoginRequest request)
    {
        if (request.Role == "patient" || request.Role == "admin")
        {
            var user = await _context.Users
                .FirstOrDefaultAsync(u => u.Email == request.Email);

            if (user == null)
            {
                return Unauthorized(new { message = "Invalid email or password" });
            }

            if (!_passwordHasher.Verify(request.Password, user.Password))
            {
                return Unauthorized(new { message = "Invalid email or password" });
            }

            if (!user.IsActive)
            {
                return Unauthorized(new { message = "Account is inactive. Please contact support." });
            }

            // In the PHP version, admin role is checked against the role column in users table
            if (request.Role == "admin" && user.Role != "admin")
            {
                return Unauthorized(new { message = "Invalid role for this user" });
            }

            var token = _jwtService.GenerateToken(user.UserId, user.Role, "user", user.FullName, user.Email);
            return Ok(new LoginResponse
            {
                Token = token,
                User = new UserData
                {
                    UserType = "user",
                    Id = user.UserId,
                    FullName = user.FullName,
                    Email = user.Email,
                    Role = user.Role
                }
            });
        }
        else if (request.Role == "doctor")
        {
            var doctor = await _context.Doctors
                .FirstOrDefaultAsync(d => d.Email == request.Email);

            if (doctor == null)
            {
                return Unauthorized(new { message = "Invalid email or password" });
            }

            if (!_passwordHasher.Verify(request.Password, doctor.Password))
            {
                return Unauthorized(new { message = "Invalid email or password" });
            }

            if (!doctor.IsAvailable)
            {
                return Unauthorized(new { message = "Doctor account is currently unavailable." });
            }

            var token = _jwtService.GenerateToken(doctor.DoctorId, "doctor", "doctor", doctor.FullName, doctor.Email);
            return Ok(new LoginResponse
            {
                Token = token,
                User = new UserData
                {
                    UserType = "doctor",
                    Id = doctor.DoctorId,
                    FullName = doctor.FullName,
                    Email = doctor.Email,
                    Role = "doctor",
                    Specialization = doctor.Specialization
                }
            });
        }

        return Unauthorized(new { message = "Invalid email or password" });
    }

    [HttpPost("register")]
    public async Task<IActionResult> Register([FromBody] RegisterRequest request)
    {
        if (await _context.Users.AnyAsync(u => u.Email == request.Email))
        {
            return BadRequest(new { message = "Email already registered" });
        }

        var user = new User
        {
            FullName = request.FullName,
            Email = request.Email,
            Phone = request.Phone,
            Address = request.Address,
            Password = _passwordHasher.Hash(request.Password),
            Role = "patient",
            IsActive = true
        };

        _context.Users.Add(user);
        await _context.SaveChangesAsync();

        return Ok(new { message = "Registration successful" });
    }
}
