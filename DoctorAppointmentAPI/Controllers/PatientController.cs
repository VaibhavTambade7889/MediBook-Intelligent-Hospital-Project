using System.Security.Claims;
using DoctorAppointmentAPI.Data;
using DoctorAppointmentAPI.Helpers;
using DoctorAppointmentAPI.Models.DTOs;
using DoctorAppointmentAPI.Models.Entities;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace DoctorAppointmentAPI.Controllers;

[Authorize(Policy = "PatientOnly")]
[ApiController]
[Route("api/[controller]")]
public class PatientController : ControllerBase
{
    private readonly AppDbContext _context;
    private readonly IPasswordHasher _passwordHasher;

    public PatientController(AppDbContext context, IPasswordHasher passwordHasher)
    {
        _context = context;
        _passwordHasher = passwordHasher;
    }

    private int CurrentUserId => int.Parse(User.FindFirstValue(ClaimTypes.NameIdentifier)!);

    [HttpGet("dashboard")]
    public async Task<IActionResult> GetDashboardData()
    {
        var patientId = CurrentUserId;
        
        var upcomingAppointments = await _context.Appointments
            .Include(a => a.Doctor)
            .Where(a => a.PatientId == patientId && (a.Status == "pending" || a.Status == "confirmed") && a.AppointmentDate >= DateOnly.FromDateTime(DateTime.Today))
            .OrderBy(a => a.AppointmentDate)
            .ThenBy(a => a.AppointmentTime)
            .Take(3)
            .Select(a => new AppointmentDto
            {
                AppointmentId = a.AppointmentId,
                DoctorName = a.Doctor.FullName,
                DoctorImage = a.Doctor.ProfileImage,
                Specialization = a.Doctor.Specialization,
                AppointmentDate = a.AppointmentDate.ToString("yyyy-MM-dd"),
                AppointmentTime = a.AppointmentTime.ToString(@"HH\:mm\:ss"),
                Status = a.Status
            })
            .ToListAsync();

        var upcomingCount = await _context.Appointments
            .CountAsync(a => a.PatientId == patientId && (a.Status == "pending" || a.Status == "confirmed"));

        var completedCount = await _context.Appointments
            .CountAsync(a => a.PatientId == patientId && a.Status == "completed");

        var totalSpent = await _context.Appointments
            .Where(a => a.PatientId == patientId && a.Status == "completed")
            .SumAsync(a => a.PaymentAmount);

        var recommendedDoctors = await _context.Doctors
            .Where(d => d.IsAvailable)
            .OrderByDescending(d => d.Rating)
            .Take(4)
            .Select(d => new DoctorProfileDto
            {
                DoctorId = d.DoctorId,
                FullName = d.FullName,
                Specialization = d.Specialization,
                Rating = d.Rating,
                ProfileImage = d.ProfileImage
            })
            .ToListAsync();

        return Ok(new
        {
            UpcomingAppointments = upcomingAppointments,
            UpcomingCount = upcomingCount,
            CompletedCount = completedCount,
            TotalSpent = totalSpent,
            RecommendedDoctors = recommendedDoctors
        });
    }

    [HttpGet("profile")]
    public async Task<IActionResult> GetProfile()
    {
        var user = await _context.Users.FindAsync(CurrentUserId);
        if (user == null) return NotFound();

        return Ok(new PatientProfileDto
        {
            UserId = user.UserId,
            FullName = user.FullName,
            Email = user.Email,
            Phone = user.Phone,
            Address = user.Address,
            ProfileImage = user.ProfileImage
        });
    }

    [HttpPut("profile")]
    public async Task<IActionResult> UpdateProfile([FromBody] UpdateProfileRequest request)
    {
        var user = await _context.Users.FindAsync(CurrentUserId);
        if (user == null) return NotFound();

        user.FullName = request.FullName;
        user.Phone = request.Phone;
        user.Address = request.Address;
        user.UpdatedAt = DateTime.UtcNow;

        await _context.SaveChangesAsync();
        return Ok(new { message = "Profile updated successfully" });
    }

    [HttpPut("change-password")]
    public async Task<IActionResult> ChangePassword([FromBody] ChangePasswordRequest request)
    {
        var user = await _context.Users.FindAsync(CurrentUserId);
        if (user == null) return NotFound();

        if (!_passwordHasher.Verify(request.CurrentPassword, user.Password))
        {
            return BadRequest(new { message = "Current password is incorrect" });
        }

        user.Password = _passwordHasher.Hash(request.NewPassword);
        user.UpdatedAt = DateTime.UtcNow;

        await _context.SaveChangesAsync();
        return Ok(new { message = "Password changed successfully" });
    }

    [HttpGet("appointments")]
    public async Task<IActionResult> GetAppointments(string? status)
    {
        var query = _context.Appointments
            .Include(a => a.Doctor)
            .Where(a => a.PatientId == CurrentUserId);

        if (!string.IsNullOrEmpty(status))
        {
            query = query.Where(a => a.Status == status);
        }

        var appointments = await query
            .OrderByDescending(a => a.AppointmentDate)
            .ThenByDescending(a => a.AppointmentTime)
            .Select(a => new AppointmentDto
            {
                AppointmentId = a.AppointmentId,
                AppointmentNumber = a.AppointmentNumber,
                DoctorId = a.DoctorId,
                DoctorName = a.Doctor.FullName,
                DoctorImage = a.Doctor.ProfileImage,
                Specialization = a.Doctor.Specialization,
                AppointmentDate = a.AppointmentDate.ToString("yyyy-MM-dd"),
                AppointmentTime = a.AppointmentTime.ToString(@"HH\:mm\:ss"),
                Status = a.Status,
                Symptoms = a.Symptoms,
                PaymentAmount = a.PaymentAmount,
                PaymentStatus = a.PaymentStatus
            })
            .ToListAsync();

        return Ok(appointments);
    }

    [HttpPost("appointments")]
    public async Task<IActionResult> BookAppointment([FromBody] BookAppointmentRequest request)
    {
        if (!DateOnly.TryParse(request.AppointmentDate, out var date) || 
            !TimeOnly.TryParse(request.AppointmentTime, out var time))
        {
            return BadRequest(new { message = "Invalid date or time format" });
        }

        // Check if slot is taken
        var exists = await _context.Appointments
            .AnyAsync(a => a.DoctorId == request.DoctorId && 
                           a.AppointmentDate == date && 
                           a.AppointmentTime == time && 
                           a.Status != "cancelled");

        if (exists) return BadRequest(new { message = "That slot is already taken" });

        var doctor = await _context.Doctors.FindAsync(request.DoctorId);
        if (doctor == null) return NotFound(new { message = "Doctor not found" });

        var aptNumber = "APT" + DateTime.Now.ToString("yyyyMMdd") + new Random().Next(100, 999);

        var appointment = new Appointment
        {
            AppointmentNumber = aptNumber,
            PatientId = CurrentUserId,
            DoctorId = request.DoctorId,
            AppointmentDate = date,
            AppointmentTime = time,
            Symptoms = request.Symptoms,
            PaymentAmount = doctor.ConsultationFee,
            Status = "pending",
            PaymentStatus = "pending"
        };

        _context.Appointments.Add(appointment);
        
        // Notify doctor
        var notification = new Notification
        {
            DoctorId = request.DoctorId,
            Title = "New Appointment",
            Message = $"New appointment booked for {date:dd MMM yyyy} at {time:hh:mm tt}",
            Type = "appointment"
        };
        _context.Notifications.Add(notification);

        await _context.SaveChangesAsync();

        return Ok(new { success = true, appointment_number = aptNumber });
    }

    [HttpPut("appointments/{id}/cancel")]
    public async Task<IActionResult> CancelAppointment(int id)
    {
        var appointment = await _context.Appointments
            .FirstOrDefaultAsync(a => a.AppointmentId == id && a.PatientId == CurrentUserId);

        if (appointment == null) return NotFound();
        if (appointment.Status != "pending") 
            return BadRequest(new { message = "Only pending appointments can be cancelled" });

        appointment.Status = "cancelled";
        appointment.UpdatedAt = DateTime.UtcNow;

        await _context.SaveChangesAsync();
        return Ok(new { message = "Appointment cancelled successfully" });
    }

    [HttpGet("doctors/recommended")]
    public async Task<IActionResult> GetRecommendedDoctors()
    {
        var doctors = await _context.Doctors
            .Where(d => d.IsAvailable)
            .OrderByDescending(d => d.Rating)
            .Take(4)
            .Select(d => new DoctorProfileDto
            {
                DoctorId = d.DoctorId,
                FullName = d.FullName,
                Specialization = d.Specialization,
                Rating = d.Rating,
                ProfileImage = d.ProfileImage
            })
            .ToListAsync();

        return Ok(doctors);
    }
}
