using System.ComponentModel.DataAnnotations;
using System.ComponentModel.DataAnnotations.Schema;

namespace DoctorAppointmentAPI.Models.Entities;

[Table("doctor_schedule")]
public class DoctorSchedule
{
    [Key]
    [Column("schedule_id")]
    public int ScheduleId { get; set; }

    [Column("doctor_id")]
    public int DoctorId { get; set; }

    [Column("day_of_week")]
    public int DayOfWeek { get; set; }

    [Column("start_time")]
    public TimeOnly StartTime { get; set; }

    [Column("end_time")]
    public TimeOnly EndTime { get; set; }

    [Column("break_start")]
    public TimeOnly? BreakStart { get; set; }

    [Column("break_end")]
    public TimeOnly? BreakEnd { get; set; }

    [Column("is_available")]
    public bool IsAvailable { get; set; } = true;

    [ForeignKey("DoctorId")]
    public Doctor Doctor { get; set; } = null!;
}
