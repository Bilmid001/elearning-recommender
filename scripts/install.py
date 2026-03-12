import os
import sys
import subprocess
import mysql.connector
from pathlib import Path

class Colors:
    GREEN = '\033[92m'
    RED = '\033[91m'
    YELLOW = '\033[93m'
    BLUE = '\033[94m'
    END = '\033[0m'

def print_header(text):
    print(f"\n{Colors.BLUE}{'='*60}{Colors.END}")
    print(f"{Colors.BLUE}{text.center(60)}{Colors.END}")
    print(f"{Colors.BLUE}{'='*60}{Colors.END}\n")

def print_success(text):
    print(f"{Colors.GREEN}✓ {text}{Colors.END}")

def print_error(text):
    print(f"{Colors.RED}✗ {text}{Colors.END}")

def print_warning(text):
    print(f"{Colors.YELLOW}⚠ {text}{Colors.END}")

def check_python():
    """Check Python version"""
    version = sys.version_info
    if version.major >= 3 and version.minor >= 8:
        print_success(f"Python {version.major}.{version.minor}.{version.micro} detected")
        return True
    else:
        print_error(f"Python 3.8+ required. Found: {version.major}.{version.minor}")
        return False

def install_dependencies():
    """Install Python dependencies"""
    print_header("INSTALLING PYTHON DEPENDENCIES")
    
    requirements = [
        'pandas', 'numpy', 'scikit-learn', 'scipy',
        'matplotlib', 'seaborn', 'joblib', 'mysql-connector-python'
    ]
    
    for package in requirements:
        try:
            __import__(package.replace('-', '_'))
            print_success(f"{package} already installed")
        except ImportError:
            print(f"Installing {package}...")
            subprocess.check_call([sys.executable, '-m', 'pip', 'install', package])
            print_success(f"{package} installed")
    
    return True

def setup_database():
    """Setup MySQL database"""
    print_header("DATABASE SETUP")
    
    # Get database credentials
    print("Enter MySQL credentials (press Enter for defaults):")
    host = input("Host [localhost]: ") or "localhost"
    user = input("User [root]: ") or "root"
    password = input("Password []: ")
    
    try:
        # Connect to MySQL
        conn = mysql.connector.connect(
            host=host,
            user=user,
            password=password
        )
        cursor = conn.cursor()
        print_success("Connected to MySQL")
        
        # Create database
        cursor.execute("CREATE DATABASE IF NOT EXISTS elearning_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")
        print_success("Database 'elearning_db' created")
        
        # Use database
        cursor.execute("USE elearning_db")
        
        # Execute schema
        schema_path = Path("database/schema.sql")
        if schema_path.exists():
            with open(schema_path, 'r', encoding='utf-8') as f:
                sql_script = f.read()
                
            # Split and execute statements
            statements = sql_script.split(';')
            for statement in statements:
                statement = statement.strip()
                if statement:
                    try:
                        cursor.execute(statement)
                    except Exception as e:
                        if "already exists" not in str(e).lower():
                            print_warning(f"SQL Warning: {e}")
            
            conn.commit()
            print_success("Database schema imported")
        else:
            print_error("schema.sql not found!")
            return False
        
        # Update config.php
        config_path = Path("backend/config.php")
        if config_path.exists():
            config_content = f"""<?php
// Database Configuration
define('DB_HOST', '{host}');
define('DB_USER', '{user}');
define('DB_PASS', '{password}');
define('DB_NAME', 'elearning_db');

// Python executable path
define('PYTHON_PATH', '{sys.executable}');

// Base paths
define('BASE_PATH', dirname(__DIR__));
define('MODEL_PATH', BASE_PATH . '/models');
define('RECOMMENDER_PATH', BASE_PATH . '/recommender');

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0);

session_start();
?>
"""
            with open(config_path, 'w') as f:
                f.write(config_content)
            print_success("Config.php updated")
        
        cursor.close()
        conn.close()
        
        return True
        
    except Exception as e:
        print_error(f"Database setup failed: {e}")
        return False

def generate_data():
    """Generate sample data"""
    print_header("GENERATING SAMPLE DATA")
    
    try:
        result = subprocess.run(
            [sys.executable, 'scripts/generate_sample_data.py'],
            capture_output=True,
            text=True
        )
        
        if result.returncode == 0:
            print(result.stdout)
            print_success("Sample data generated")
            return True
        else:
            print_error(f"Data generation failed: {result.stderr}")
            return False
            
    except Exception as e:
        print_error(f"Error generating data: {e}")
        return False

def train_models():
    """Train ML models"""
    print_header("TRAINING MACHINE LEARNING MODELS")
    print("This may take 2-3 minutes...\n")
    
    try:
        result = subprocess.run(
            [sys.executable, 'scripts/train_models.py'],
            capture_output=False,  # Show output in real-time
            text=True
        )
        
        if result.returncode == 0:
            print_success("Models trained successfully")
            return True
        else:
            print_error("Model training failed")
            return False
            
    except Exception as e:
        print_error(f"Error training models: {e}")
        return False

def verify_installation():
    """Verify installation is complete"""
    print_header("VERIFYING INSTALLATION")
    
    all_good = True
    
    # Check models directory
    if Path("models/content_based_model.pkl").exists():
        print_success("Content-based model found")
    else:
        print_error("Content-based model missing")
        all_good = False
    
    if Path("models/collaborative_model.pkl").exists():
        print_success("Collaborative model found")
    else:
        print_error("Collaborative model missing")
        all_good = False
    
    # Check database
    try:
        import mysql.connector
        conn = mysql.connector.connect(
            host='localhost',
            user='root',
            password='',
            database='elearning_db'
        )
        cursor = conn.cursor()
        
        # Check courses
        cursor.execute("SELECT COUNT(*) FROM courses")
        course_count = cursor.fetchone()[0]
        if course_count > 0:
            print_success(f"Database has {course_count} courses")
        else:
            print_warning("No courses in database")
        
        # Check users
        cursor.execute("SELECT COUNT(*) FROM users")
        user_count = cursor.fetchone()[0]
        if user_count > 0:
            print_success(f"Database has {user_count} users")
        else:
            print_warning("No users in database")
        
        cursor.close()
        conn.close()
        
    except Exception as e:
        print_error(f"Database check failed: {e}")
        all_good = False
    
    return all_good

def main():
    """Main installation routine"""
    print_header("E-LEARNING RECOMMENDER SYSTEM")
    print_header("AUTOMATED INSTALLATION")
    
    print("\nThis script will:")
    print("1. Check Python version")
    print("2. Install required libraries")
    print("3. Setup MySQL database")
    print("4. Generate sample data")
    print("5. Train recommendation models")
    print("\nEstimated time: 5-10 minutes\n")
    
    response = input("Continue with installation? (y/n): ")
    if response.lower() != 'y':
        print("Installation cancelled.")
        return
    
    # Step 1: Check Python
    if not check_python():
        print_error("Installation aborted: Python version too old")
        return
    
    # Step 2: Install dependencies
    if not install_dependencies():
        print_error("Installation aborted: Dependency installation failed")
        return
    
    # Step 3: Setup database
    if not setup_database():
        print_error("Installation aborted: Database setup failed")
        return
    
    # Step 4: Generate data
    if not generate_data():
        print_warning("Sample data generation failed (you can run it manually later)")
    
    # Step 5: Train models
    if not train_models():
        print_warning("Model training failed (you can run it manually later)")
    
    # Step 6: Verify
    if verify_installation():
        print_header("INSTALLATION COMPLETE!")
        print("\n✅ System is ready to use!\n")
        print("Next steps:")
        print("1. Ensure Apache and MySQL are running in XAMPP")
        print("2. Open browser and go to:")
        print("   http://localhost/elearning-recommender/frontend/index.php")
        print("3. Login with:")
        print("   Email: student1@email.com")
        print("   Password: password\n")
    else:
        print_header("INSTALLATION COMPLETED WITH WARNINGS")
        print("\nPlease check the errors above and fix them manually.")

if __name__ == "__main__":
    main()

