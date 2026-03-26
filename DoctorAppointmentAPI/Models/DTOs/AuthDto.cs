namespace DoctorAppointmentAPI.Models.DTOs;

public class LoginRequest
{
    public string Email { get; set; } = string.Empty;
    public string Password { get; set; } = string.Empty;
    public string Role { get; set; } = string.Empty; // patient, doctor, admin
}

public class LoginResponse
{
    public string Token { get; set; } = string.Empty;
    public UserData User { get; set; } = null!;
}

public class UserData
{
    public string UserType { get; set; } = string.Empty; // patient, doctor, admin
    public int Id { get; set; }
    public string FullName { get; set; } = string.Empty;
    public string Email { get; set; } = string.Empty;
    public string Role { get; set; } = string.Empty;
    public string? Specialization { get; set; }
}
