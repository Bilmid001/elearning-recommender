import sys
import json
import argparse
import mysql.connector
import pandas as pd
import joblib
import os

# Add current directory to path
sys.path.insert(0, os.path.dirname(__file__))

from content_based import ContentBasedRecommender
from collaborative import CollaborativeRecommender
from hybrid import HybridRecommender

def connect_database():
    """Connect to MySQL database"""
    try:
        connection = mysql.connector.connect(
            host='localhost',
            database='elearning_db',
            user='root',
            password=''  # Change this
        )
        return connection
    except Exception as e:
        print(json.dumps({'error': str(e)}), file=sys.stderr)
        sys.exit(1)

def load_models():
    """Load trained models"""
    try:
        content_model = ContentBasedRecommender()
        content_model.load_model('models/content_based_model.pkl')
        
        collab_model = CollaborativeRecommender()
        collab_model.load_model('models/collaborative_model.pkl')
        
        return content_model, collab_model
    except Exception as e:
        print(json.dumps({'error': f'Model loading error: {str(e)}'}), file=sys.stderr)
        sys.exit(1)

def get_user_data(connection, user_id):
    """Get user interactions and course data"""
    # Get user interactions
    interactions_query = f"""
        SELECT i.*, e.enrollment_id as enrolled
        FROM interactions i
        LEFT JOIN enrollments e ON i.user_id = e.user_id AND i.course_id = e.course_id
        WHERE i.user_id = {user_id}
    """
    interactions_df = pd.read_sql(interactions_query, connection)
    
    # Get all courses
    courses_query = """
        SELECT c.*, cat.category_name 
        FROM courses c
        LEFT JOIN categories cat ON c.category_id = cat.category_id
    """
    courses_df = pd.read_sql(courses_query, connection)
    
    return interactions_df, courses_df

def main():
    parser = argparse.ArgumentParser(description='Generate course recommendations')
    parser.add_argument('--user_id', type=int, required=True, help='User ID')
    parser.add_argument('--algorithm', type=str, default='hybrid', 
                       choices=['content', 'collaborative', 'hybrid'],
                       help='Recommendation algorithm')
    parser.add_argument('--top_n', type=int, default=10, help='Number of recommendations')
    
    args = parser.parse_args()
    
    try:
        # Connect to database
        connection = connect_database()
        
        # Load data
        interactions_df, courses_df = get_user_data(connection, args.user_id)
        
        # Load models
        content_model, collab_model = load_models()
        
        # Generate recommendations based on algorithm
        if args.algorithm == 'content':
            recommendations = content_model.get_user_recommendations(
                interactions_df, courses_df, top_n=args.top_n
            )
        elif args.algorithm == 'collaborative':
            recommendations = collab_model.get_user_recommendations(
                args.user_id, top_n=args.top_n
            )
        else:  # hybrid
            hybrid_model = HybridRecommender()
            hybrid_model.content_model = content_model
            hybrid_model.collab_model = collab_model
            recommendations = hybrid_model.get_recommendations(
                args.user_id, interactions_df, courses_df, top_n=args.top_n
            )
        
        # Output as JSON
        print(json.dumps(recommendations))
        
        connection.close()
        
    except Exception as e:
        print(json.dumps({'error': str(e)}), file=sys.stderr)
        sys.exit(1)

if __name__ == '__main__':
    main()

