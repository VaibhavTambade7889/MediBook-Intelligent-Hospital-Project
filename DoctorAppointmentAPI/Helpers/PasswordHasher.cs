namespace DoctorAppointmentAPI.Helpers;

public interface IPasswordHasher
{
    string Hash(string password);
    bool Verify(string password, string hash);
}

public class PasswordHasher : IPasswordHasher
{
    public string Hash(string password)
    {
        return BCrypt.Net.BCrypt.HashPassword(password);
    }

    public bool Verify(string password, string hash)
    {
        // BCrypt.Net is compatible with PHP's $2y$ hashes
        return BCrypt.Net.BCrypt.Verify(password, hash);
    }
}
