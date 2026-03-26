using System;
using DoctorAppointmentAPI.Data;
using DoctorAppointmentAPI.Models.DTOs;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace DoctorAppointmentAPI.Controllers;

[ApiController]
[Route("api/[controller]")]
public class PublicController : ControllerBase
{
    private readonly AppDbContext _context;

    public PublicController(AppDbContext context)
    {
        _context = context;
    }

    [HttpGet("doctors")]
    public async Task<IActionResult> GetDoctors()
    {
        var doctors = await _context.Doctors
            .Where(d => d.IsAvailable)
            .Select(d => new DoctorProfileDto
            {
                DoctorId = d.DoctorId,
                FullName = d.FullName,
                Specialization = d.Specialization,
                ConsultationFee = d.ConsultationFee,
                ProfileImage = d.ProfileImage,
                Rating = d.Rating
            })
            .ToListAsync();

        return Ok(doctors);
    }

    [HttpGet("stats")]
    public async Task<IActionResult> GetStats()
    {
        var totalDoctors = await _context.Doctors.CountAsync(d => d.IsAvailable);
        var totalPatients = await _context.Users.CountAsync(u => u.Role == "patient");
        var totalAppointments = await _context.Appointments.CountAsync(a => a.Status != "cancelled");

        // Debug info
        var admin = await _context.Users.Where(u => u.Role == "admin").Select(u => new { u.Email, u.IsActive, HashPrefix = u.Password.Substring(0, 10) }).FirstOrDefaultAsync();
        var doctor = await _context.Doctors.Select(d => new { d.Email, d.IsAvailable, HashPrefix = d.Password.Substring(0, 10) }).FirstOrDefaultAsync();

        return Ok(new { 
            totalDoctors, 
            totalPatients, 
            totalAppointments,
            debug = new { admin, doctor }
        });
    }

    [HttpGet("doctors/featured")]
    public async Task<IActionResult> GetFeaturedDoctors()
    {
        var doctors = await _context.Doctors
            .Where(d => d.IsAvailable)
            .OrderByDescending(d => d.Rating)
            .Take(6)
            .Select(d => new DoctorProfileDto
            {
                DoctorId = d.DoctorId,
                FullName = d.FullName,
                Specialization = d.Specialization,
                Rating = d.Rating,
                TotalReviews = d.TotalReviews,
                ProfileImage = d.ProfileImage,
                ConsultationFee = d.ConsultationFee
            })
            .ToListAsync();

        return Ok(doctors);
    }

    [HttpGet("doctors/{id}")]
    public async Task<IActionResult> GetDoctorDetails(int id)
    {
        var doctor = await _context.Doctors
            .Where(d => d.DoctorId == id)
            .Select(d => new DoctorProfileDto
            {
                DoctorId = d.DoctorId,
                FullName = d.FullName,
                Specialization = d.Specialization,
                Qualification = d.Qualification,
                ExperienceYears = d.ExperienceYears,
                ConsultationFee = d.ConsultationFee,
                Bio = d.Bio,
                ProfileImage = d.ProfileImage,
                Rating = d.Rating,
                TotalReviews = d.TotalReviews
            })
            .FirstOrDefaultAsync();

        if (doctor == null) return NotFound();

        return Ok(doctor);
    }

    [HttpGet("slots")]
    public async Task<IActionResult> GetAvailableSlots(int doctor_id, string date)
    {
        if (!DateOnly.TryParse(date, out var appointmentDate))
            return BadRequest(new { message = "Invalid date format" });

        var dayOfWeek = (int)appointmentDate.DayOfWeek;
        
        // Match PHP date('w'): 0 (Sun) to 6 (Sat)
        // .NET DayOfWeek: 0 (Sun) to 6 (Sat)
        
        var schedule = await _context.DoctorSchedules
            .FirstOrDefaultAsync(s => s.DoctorId == doctor_id && s.DayOfWeek == dayOfWeek && s.IsAvailable);

        if (schedule == null) return Ok(new List<string>());

        var bookedTimes = await _context.Appointments
            .Where(a => a.DoctorId == doctor_id && a.AppointmentDate == appointmentDate && a.Status != "cancelled")
            .Select(a => a.AppointmentTime)
            .ToListAsync();

        var slots = new List<string>();
        var current = schedule.StartTime;
        var end = schedule.EndTime;
        
        while (current < end)
        {
            // Check if in break
            bool inBreak = false;
            if (schedule.BreakStart.HasValue && schedule.BreakEnd.HasValue)
            {
                if (current >= schedule.BreakStart.Value && current < schedule.BreakEnd.Value)
                    inBreak = true;
            }

            if (!inBreak && !bookedTimes.Contains(current))
            {
                slots.Add(current.ToString(@"HH\:mm\:ss"));
            }

            current = current.AddMinutes(30);
        }

        return Ok(slots);
    }
}
