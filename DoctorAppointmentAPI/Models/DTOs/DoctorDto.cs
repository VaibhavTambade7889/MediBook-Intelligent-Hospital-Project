namespace DoctorAppointmentAPI.Models.DTOs;

public class DoctorProfileDto
{
    public int DoctorId { get; set; }
    public string FullName { get; set; } = string.Empty;
    public string Email { get; set; } = string.Empty;
    public string Specialization { get; set; } = string.Empty;
    public string? Qualification { get; set; }
    public int? ExperienceYears { get; set; }
    public decimal? ConsultationFee { get; set; }
    public string? Phone { get; set; }
    public string? Address { get; set; }
    public string? Bio { get; set; }
    public string ProfileImage { get; set; } = string.Empty;
    public bool IsAvailable { get; set; }
    public decimal Rating { get; set; }
    public int TotalReviews { get; set; }
}

public class UpdateDoctorProfileRequest
{
    public string Specialization { get; set; } = string.Empty;
    public string? Qualification { get; set; }
    public int? ExperienceYears { get; set; }
    public decimal? ConsultationFee { get; set; }
    public string? Phone { get; set; }
    public string? Address { get; set; }
    public string? Bio { get; set; }
    public bool IsAvailable { get; set; }
}

public class ScheduleDto
{
    public int DayOfWeek { get; set; }
    public string StartTime { get; set; } = string.Empty;
    public string EndTime { get; set; } = string.Empty;
    public string? BreakStart { get; set; }
    public string? BreakEnd { get; set; }
    public bool IsAvailable { get; set; }
}
