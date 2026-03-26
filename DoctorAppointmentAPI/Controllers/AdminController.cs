using DoctorAppointmentAPI.Data;
using DoctorAppointmentAPI.Helpers;
using DoctorAppointmentAPI.Models.DTOs;
using DoctorAppointmentAPI.Models.Entities;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace DoctorAppointmentAPI.Controllers;

[Authorize(Policy = "AdminOnly")]
[ApiController]
[Route("api/[controller]")]
public class AdminController : ControllerBase
{
    [HttpGet("reports")]
    public async Task<IActionResult> GetReportsData()
    {
        var last7Days = Enumerable.Range(0, 7)
            .Select(i => DateOnly.FromDateTime(DateTime.Today.AddDays(-i)))
            .OrderBy(d => d)
            .ToList();

        var apptsByDate = await _context.Appointments
            .Where(a => a.AppointmentDate >= last7Days.First())
            .GroupBy(a => a.AppointmentDate)
            .Select(g => new { Date = g.Key, Count = g.Count() })
            .ToListAsync();

        var chartData = last7Days.Select(d => new
        {
            Date = d.ToString("MMM dd"),
            Count = apptsByDate.FirstOrDefault(a => a.Date == d)?.Count ?? 0
        }).ToList();

        var statusBreakdown = await _context.Appointments
            .GroupBy(a => a.Status)
            .Select(g => new { Status = g.Key, Count = g.Count() })
            .ToListAsync();

        return Ok(new
        {
            DailyStats = chartData,
            StatusBreakdown = statusBreakdown
        });
    }

    private readonly AppDbContext _context;
    private readonly IPasswordHasher _passwordHasher;

    public AdminController(AppDbContext context, IPasswordHasher passwordHasher)
    {
        _context = context;
        _passwordHasher = passwordHasher;
    }

    [HttpGet("dashboard")]
    public async Task<IActionResult> GetAdminDashboardData()
    {
        var stats = new AdminStatsDto
        {
            TotalDoctors = await _context.Doctors.CountAsync(),
            TotalPatients = await _context.Users.CountAsync(u => u.Role == "patient"),
            TotalAppointments = await _context.Appointments.CountAsync(),
            TotalRevenue = await _context.Appointments
                .Where(a => a.Status == "completed" && a.PaymentAmount.HasValue)
                .SumAsync(a => a.PaymentAmount!.Value)
        };

        var recentAppointments = await _context.Appointments
            .Include(a => a.Patient)
            .Include(a => a.Doctor)
            .OrderByDescending(a => a.CreatedAt)
            .Take(10)
            .Select(a => new AppointmentDto
            {
                AppointmentId = a.AppointmentId,
                PatientName = a.Patient.FullName,
                DoctorName = a.Doctor.FullName,
                AppointmentDate = a.AppointmentDate.ToString("yyyy-MM-dd"),
                Status = a.Status
            })
            .ToListAsync();

        var topDoctors = await _context.Doctors
            .Select(d => new
            {
                FullName = d.FullName,
                Specialization = d.Specialization,
                AppointmentCount = _context.Appointments.Count(a => a.DoctorId == d.DoctorId)
            })
            .OrderByDescending(d => d.AppointmentCount)
            .Take(5)
            .ToListAsync();

        return Ok(new
        {
            Stats = stats,
            RecentAppointments = recentAppointments,
            TopDoctors = topDoctors
        });
    }

    [HttpGet("stats")]
    public async Task<IActionResult> GetStats()
    {
        var stats = new AdminStatsDto
        {
            TotalDoctors = await _context.Doctors.CountAsync(),
            TotalPatients = await _context.Users.CountAsync(u => u.Role == "patient"),
            TotalAppointments = await _context.Appointments.CountAsync(),
            TotalRevenue = await _context.Appointments
                .Where(a => a.Status == "completed" && a.PaymentAmount.HasValue)
                .SumAsync(a => a.PaymentAmount!.Value)
        };

        return Ok(stats);
    }

    [HttpGet("doctors")]
    public async Task<IActionResult> GetDoctors()
    {
        var doctors = await _context.Doctors
            .OrderBy(d => d.FullName)
            .Select(d => new DoctorProfileDto
            {
                DoctorId = d.DoctorId,
                FullName = d.FullName,
                Email = d.Email,
                Specialization = d.Specialization,
                Phone = d.Phone,
                ConsultationFee = d.ConsultationFee,
                IsAvailable = d.IsAvailable
            })
            .ToListAsync();

        return Ok(doctors);
    }

    [HttpPost("doctors")]
    public async Task<IActionResult> CreateDoctor([FromBody] CreateDoctorRequest request)
    {
        if (await _context.Doctors.AnyAsync(d => d.Email == request.Email))
            return BadRequest(new { message = "Email already used" });

        var doctor = new Doctor
        {
            FullName = request.FullName,
            Email = request.Email,
            Password = _passwordHasher.Hash(request.Password),
            Specialization = request.Specialization,
            Qualification = request.Qualification,
            ExperienceYears = request.ExperienceYears,
            ConsultationFee = request.ConsultationFee,
            Phone = request.Phone,
            Bio = request.Bio,
            IsAvailable = true
        };

        _context.Doctors.Add(doctor);
        await _context.SaveChangesAsync();

        return Ok(new { message = "Doctor added successfully" });
    }

    [HttpPut("doctors/{id}")]
    public async Task<IActionResult> UpdateDoctor(int id, [FromBody] UpdateDoctorRequest request)
    {
        var doctor = await _context.Doctors.FindAsync(id);
        if (doctor == null) return NotFound();

        doctor.FullName = request.FullName;
        doctor.Email = request.Email;
        doctor.Specialization = request.Specialization;
        doctor.Qualification = request.Qualification;
        doctor.ExperienceYears = request.ExperienceYears;
        doctor.ConsultationFee = request.ConsultationFee;
        doctor.Phone = request.Phone;
        doctor.Bio = request.Bio;
        doctor.UpdatedAt = DateTime.UtcNow;

        if (!string.IsNullOrEmpty(request.Password))
        {
            doctor.Password = _passwordHasher.Hash(request.Password);
        }

        await _context.SaveChangesAsync();
        return Ok(new { message = "Doctor updated successfully" });
    }

    [HttpDelete("doctors/{id}")]
    public async Task<IActionResult> DeleteDoctor(int id)
    {
        var doctor = await _context.Doctors.Include(d => d.Appointments).FirstOrDefaultAsync(d => d.DoctorId == id);
        if (doctor == null) return NotFound();

        if (doctor.Appointments.Any())
            return BadRequest(new { message = "Cannot delete doctor with existing appointments" });

        _context.Doctors.Remove(doctor);
        await _context.SaveChangesAsync();

        return Ok(new { message = "Doctor deleted successfully" });
    }

    [HttpGet("appointments")]
    public async Task<IActionResult> GetAllAppointments()
    {
        var appointments = await _context.Appointments
            .Include(a => a.Patient)
            .Include(a => a.Doctor)
            .OrderByDescending(a => a.AppointmentDate)
            .Select(a => new AppointmentDto
            {
                AppointmentId = a.AppointmentId,
                AppointmentNumber = a.AppointmentNumber,
                PatientName = a.Patient.FullName,
                DoctorName = a.Doctor.FullName,
                AppointmentDate = a.AppointmentDate.ToString("yyyy-MM-dd"),
                AppointmentTime = a.AppointmentTime.ToString(@"HH\:mm\:ss"),
                Status = a.Status,
                PaymentAmount = a.PaymentAmount
            })
            .ToListAsync();

        return Ok(appointments);
    }

    [HttpPut("appointments/{id}/status")]
    public async Task<IActionResult> UpdateAnyAppointmentStatus(int id, [FromBody] string status)
    {
        var appointment = await _context.Appointments.FindAsync(id);
        if (appointment == null) return NotFound();

        appointment.Status = status;
        appointment.UpdatedAt = DateTime.UtcNow;

        await _context.SaveChangesAsync();
        return Ok(new { message = "Appointment status updated" });
    }
}
