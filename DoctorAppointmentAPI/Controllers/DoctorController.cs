using System.Security.Claims;
using DoctorAppointmentAPI.Data;
using DoctorAppointmentAPI.Models.DTOs;
using DoctorAppointmentAPI.Models.Entities;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace DoctorAppointmentAPI.Controllers;

[Authorize(Policy = "DoctorOnly")]
[ApiController]
[Route("api/[controller]")]
public class DoctorController : ControllerBase
{
    private readonly AppDbContext _context;

    public DoctorController(AppDbContext context)
    {
        _context = context;
    }

    private int CurrentDoctorId => int.Parse(User.FindFirstValue(ClaimTypes.NameIdentifier)!);

    [HttpGet("dashboard")]
    public async Task<IActionResult> GetDashboardData()
    {
        var doctorId = CurrentDoctorId;
        var today = DateOnly.FromDateTime(DateTime.Today);

        var todayAppointments = await _context.Appointments
            .Include(a => a.Patient)
            .Where(a => a.DoctorId == doctorId && a.AppointmentDate == today)
            .OrderBy(a => a.AppointmentTime)
            .Select(a => new AppointmentDto
            {
                AppointmentId = a.AppointmentId,
                PatientName = a.Patient.FullName,
                PatientImage = a.Patient.ProfileImage,
                AppointmentTime = a.AppointmentTime.ToString(@"HH\:mm\:ss"),
                Status = a.Status,
                Symptoms = a.Symptoms
            })
            .ToListAsync();

        var totalPatients = await _context.Appointments
            .Where(a => a.DoctorId == doctorId)
            .Select(a => a.PatientId)
            .Distinct()
            .CountAsync();

        var completedCount = await _context.Appointments
            .CountAsync(a => a.DoctorId == doctorId && a.Status == "completed");

        var upcomingCount = await _context.Appointments
            .CountAsync(a => a.DoctorId == doctorId && a.AppointmentDate >= today && a.Status != "cancelled");

        var recentReviews = await _context.Reviews
            .Include(r => r.Patient)
            .Where(r => r.DoctorId == doctorId)
            .OrderByDescending(r => r.CreatedAt)
            .Take(5)
            .Select(r => new {
                r.Rating,
                r.Comment,
                PatientName = r.Patient.FullName,
                Date = r.CreatedAt.ToString("yyyy-MM-dd")
            })
            .ToListAsync();

        var doctor = await _context.Doctors.FindAsync(doctorId);

        return Ok(new
        {
            TodayAppointments = todayAppointments,
            TotalPatients = totalPatients,
            CompletedCount = completedCount,
            UpcomingCount = upcomingCount,
            AvgRating = doctor?.Rating ?? 0,
            RecentReviews = recentReviews,
            Specialization = doctor?.Specialization
        });
    }

    [HttpGet("profile")]
    public async Task<IActionResult> GetProfile()
    {
        var doctor = await _context.Doctors.FindAsync(CurrentDoctorId);
        if (doctor == null) return NotFound();

        return Ok(new DoctorProfileDto
        {
            DoctorId = doctor.DoctorId,
            FullName = doctor.FullName,
            Email = doctor.Email,
            Specialization = doctor.Specialization,
            Qualification = doctor.Qualification,
            ExperienceYears = doctor.ExperienceYears,
            ConsultationFee = doctor.ConsultationFee,
            Phone = doctor.Phone,
            Address = doctor.Address,
            Bio = doctor.Bio,
            ProfileImage = doctor.ProfileImage,
            IsAvailable = doctor.IsAvailable,
            Rating = doctor.Rating,
            TotalReviews = doctor.TotalReviews
        });
    }

    [HttpPut("profile")]
    public async Task<IActionResult> UpdateProfile([FromBody] UpdateDoctorProfileRequest request)
    {
        var doctor = await _context.Doctors.FindAsync(CurrentDoctorId);
        if (doctor == null) return NotFound();

        doctor.Specialization = request.Specialization;
        doctor.Qualification = request.Qualification;
        doctor.ExperienceYears = request.ExperienceYears;
        doctor.ConsultationFee = request.ConsultationFee;
        doctor.Phone = request.Phone;
        doctor.Address = request.Address;
        doctor.Bio = request.Bio;
        doctor.IsAvailable = request.IsAvailable;
        doctor.UpdatedAt = DateTime.UtcNow;

        await _context.SaveChangesAsync();
        return Ok(new { message = "Profile updated successfully" });
    }

    [HttpGet("appointments")]
    public async Task<IActionResult> GetAppointments(string? date)
    {
        var query = _context.Appointments
            .Include(a => a.Patient)
            .Where(a => a.DoctorId == CurrentDoctorId);

        if (!string.IsNullOrEmpty(date) && DateOnly.TryParse(date, out var filterDate))
        {
            query = query.Where(a => a.AppointmentDate == filterDate);
        }

        var appointments = await query
            .OrderByDescending(a => a.AppointmentDate)
            .ThenByDescending(a => a.AppointmentTime)
            .Select(a => new AppointmentDto
            {
                AppointmentId = a.AppointmentId,
                AppointmentNumber = a.AppointmentNumber,
                PatientId = a.PatientId,
                PatientName = a.Patient.FullName,
                PatientImage = a.Patient.ProfileImage,
                AppointmentDate = a.AppointmentDate.ToString("yyyy-MM-dd"),
                AppointmentTime = a.AppointmentTime.ToString(@"HH\:mm\:ss"),
                Status = a.Status,
                Symptoms = a.Symptoms
            })
            .ToListAsync();

        return Ok(appointments);
    }

    [HttpPut("appointments/{id}/status")]
    public async Task<IActionResult> UpdateAppointmentStatus(int id, [FromBody] string status)
    {
        var appointment = await _context.Appointments
            .FirstOrDefaultAsync(a => a.AppointmentId == id && a.DoctorId == CurrentDoctorId);

        if (appointment == null) return NotFound();

        appointment.Status = status;
        appointment.UpdatedAt = DateTime.UtcNow;

        await _context.SaveChangesAsync();
        return Ok(new { message = $"Appointment status updated to {status}" });
    }

    [HttpGet("schedule")]
    public async Task<IActionResult> GetSchedule()
    {
        var schedules = await _context.DoctorSchedules
            .Where(s => s.DoctorId == CurrentDoctorId)
            .Select(s => new ScheduleDto
            {
                DayOfWeek = s.DayOfWeek,
                StartTime = s.StartTime.ToString(@"HH\:mm\:ss"),
                EndTime = s.EndTime.ToString(@"HH\:mm\:ss"),
                BreakStart = s.BreakStart.HasValue ? s.BreakStart.Value.ToString(@"HH\:mm\:ss") : null,
                BreakEnd = s.BreakEnd.HasValue ? s.BreakEnd.Value.ToString(@"HH\:mm\:ss") : null,
                IsAvailable = s.IsAvailable
            })
            .ToListAsync();

        return Ok(schedules);
    }

    [HttpPut("schedule")]
    public async Task<IActionResult> UpdateSchedule([FromBody] List<ScheduleDto> schedules)
    {
        // Replace all existing schedule rows for this doctor
        var existing = await _context.DoctorSchedules
            .Where(s => s.DoctorId == CurrentDoctorId)
            .ToListAsync();
        
        _context.DoctorSchedules.RemoveRange(existing);

        foreach (var s in schedules)
        {
            _context.DoctorSchedules.Add(new DoctorSchedule
            {
                DoctorId = CurrentDoctorId,
                DayOfWeek = s.DayOfWeek,
                StartTime = TimeOnly.Parse(s.StartTime),
                EndTime = TimeOnly.Parse(s.EndTime),
                BreakStart = string.IsNullOrEmpty(s.BreakStart) ? null : TimeOnly.Parse(s.BreakStart),
                BreakEnd = string.IsNullOrEmpty(s.BreakEnd) ? null : TimeOnly.Parse(s.BreakEnd),
                IsAvailable = s.IsAvailable
            });
        }

        await _context.SaveChangesAsync();
        return Ok(new { message = "Schedule updated successfully" });
    }

    [HttpGet("reviews")]
    public async Task<IActionResult> GetReviews()
    {
        var reviews = await _context.Reviews
            .Include(r => r.Patient)
            .Where(r => r.DoctorId == CurrentDoctorId)
            .OrderByDescending(r => r.CreatedAt)
            .Select(r => new {
                r.ReviewId,
                r.Rating,
                r.Comment,
                PatientName = r.Patient.FullName,
                Date = r.CreatedAt.ToString("yyyy-MM-dd")
            })
            .ToListAsync();

        return Ok(reviews);
    }

    // Prescription Endpoints
    [HttpPost("appointments/{id}/prescriptions")]
    public async Task<IActionResult> AddPrescription(int id, [FromBody] PrescriptionDto dto)
    {
        var appointment = await _context.Appointments
            .FirstOrDefaultAsync(a => a.AppointmentId == id && a.DoctorId == CurrentDoctorId);

        if (appointment == null) return NotFound(new { message = "Appointment not found" });

        var prescription = new Prescription
        {
            AppointmentId = id,
            MedicationName = dto.MedicationName,
            Dosage = dto.Dosage,
            Frequency = dto.Frequency,
            Duration = dto.Duration,
            Instructions = dto.Instructions,
            CreatedAt = DateTime.UtcNow,
            UpdatedAt = DateTime.UtcNow
        };

        _context.Prescriptions.Add(prescription);
        
        // Also update the legacy prescription field in appointments table for compatibility
        appointment.Prescription = dto.MedicationName + " - " + dto.Instructions;
        appointment.Status = "completed"; // Mark as completed when prescription is written

        await _context.SaveChangesAsync();
        return Ok(new { message = "Prescription added successfully" });
    }

    [HttpGet("appointments/{id}/prescriptions")]
    public async Task<IActionResult> GetPrescriptionsByAppointment(int id)
    {
        var prescriptions = await _context.Prescriptions
            .Where(p => p.AppointmentId == id)
            .Select(p => new PrescriptionDto
            {
                PrescriptionId = p.PrescriptionId,
                AppointmentId = p.AppointmentId,
                MedicationName = p.MedicationName,
                Dosage = p.Dosage,
                Frequency = p.Frequency,
                Duration = p.Duration,
                Instructions = p.Instructions,
                CreatedAt = p.CreatedAt
            })
            .ToListAsync();

        return Ok(prescriptions);
    }

    // Medical Record Endpoints
    [HttpGet("patients")]
    public async Task<IActionResult> GetPatients()
    {
        var patients = await _context.Appointments
            .Include(a => a.Patient)
            .Where(a => a.DoctorId == CurrentDoctorId)
            .Select(a => a.Patient)
            .Distinct()
            .Select(p => new {
                p.UserId,
                p.FullName,
                p.Email,
                p.Phone,
                LastVisit = _context.Appointments
                    .Where(a => a.PatientId == p.UserId && a.DoctorId == CurrentDoctorId)
                    .OrderByDescending(a => a.AppointmentDate)
                    .Select(a => a.AppointmentDate)
                    .FirstOrDefault()
            })
            .ToListAsync();

        return Ok(patients);
    }

    [HttpGet("patients/{id}/records")]
    public async Task<IActionResult> GetPatientMedicalRecords(int id)
    {
        var records = await _context.MedicalRecords
            .Where(m => m.PatientId == id && m.DoctorId == CurrentDoctorId)
            .OrderByDescending(m => m.VisitDate)
            .Select(m => new MedicalRecordDto
            {
                RecordId = m.RecordId,
                PatientId = m.PatientId,
                DoctorId = m.DoctorId,
                Diagnosis = m.Diagnosis,
                Treatment = m.Treatment,
                LabResults = m.LabResults,
                Notes = m.Notes,
                VisitDate = m.VisitDate
            })
            .ToListAsync();

        return Ok(records);
    }

    [HttpPost("patients/{id}/records")]
    public async Task<IActionResult> AddMedicalRecord(int id, [FromBody] MedicalRecordDto dto)
    {
        var record = new MedicalRecord
        {
            PatientId = id,
            DoctorId = CurrentDoctorId,
            Diagnosis = dto.Diagnosis,
            Treatment = dto.Treatment,
            LabResults = dto.LabResults,
            Notes = dto.Notes,
            VisitDate = DateTime.UtcNow,
            CreatedAt = DateTime.UtcNow,
            UpdatedAt = DateTime.UtcNow
        };

        _context.MedicalRecords.Add(record);
        await _context.SaveChangesAsync();
        return Ok(new { message = "Medical record added successfully" });
    }
}
