using System.ComponentModel.DataAnnotations;
using System.ComponentModel.DataAnnotations.Schema;

namespace DoctorAppointmentAPI.Models.Entities;

[Table("doctors")]
public class Doctor
{
    [Key]
    [Column("doctor_id")]
    public int DoctorId { get; set; }

    [Column("full_name")]
    public string FullName { get; set; } = string.Empty;

    [Column("email")]
    public string Email { get; set; } = string.Empty;

    [Column("password")]
    public string Password { get; set; } = string.Empty;

    [Column("specialization")]
    public string Specialization { get; set; } = string.Empty;

    [Column("qualification")]
    public string? Qualification { get; set; }

    [Column("experience_years")]
    public int? ExperienceYears { get; set; }

    [Column("consultation_fee")]
    public decimal? ConsultationFee { get; set; }

    [Column("phone")]
    public string? Phone { get; set; }

    [Column("address")]
    public string? Address { get; set; }

    [Column("bio")]
    public string? Bio { get; set; }

    [Column("profile_image")]
    public string ProfileImage { get; set; } = "default-doctor.png";

    [Column("is_available")]
    public bool IsAvailable { get; set; } = true;

    [Column("rating")]
    public decimal Rating { get; set; } = 0;

    [Column("total_reviews")]
    public int TotalReviews { get; set; } = 0;

    [Column("created_at")]
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;

    [Column("updated_at")]
    public DateTime UpdatedAt { get; set; } = DateTime.UtcNow;

    // Navigation
    public ICollection<Appointment> Appointments { get; set; } = new List<Appointment>();
    public ICollection<DoctorSchedule> Schedules { get; set; } = new List<DoctorSchedule>();
    public ICollection<Review> Reviews { get; set; } = new List<Review>();
    public ICollection<Notification> Notifications { get; set; } = new List<Notification>();
    public ICollection<MedicalRecord> MedicalRecords { get; set; } = new List<MedicalRecord>();
}
