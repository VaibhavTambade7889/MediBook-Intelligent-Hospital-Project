namespace DoctorAppointmentAPI.Models.DTOs;

public class AdminStatsDto
{
    public int TotalDoctors { get; set; }
    public int TotalPatients { get; set; }
    public int TotalAppointments { get; set; }
    public decimal TotalRevenue { get; set; }
}

public class CreateDoctorRequest
{
    public string FullName { get; set; } = string.Empty;
    public string Email { get; set; } = string.Empty;
    public string Password { get; set; } = string.Empty;
    public string Specialization { get; set; } = string.Empty;
    public string? Qualification { get; set; }
    public int? ExperienceYears { get; set; }
    public decimal? ConsultationFee { get; set; }
    public string? Phone { get; set; }
    public string? Bio { get; set; }
}

public class UpdateDoctorRequest : CreateDoctorRequest
{
    // Password is optional for updates
    public new string? Password { get; set; }
}
