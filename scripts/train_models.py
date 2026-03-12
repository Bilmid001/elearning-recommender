"""
Complete Model Training Script
Run this to train and save all recommendation models
"""

import pandas as pd
import numpy as np
import mysql.connector
from mysql.connector import Error
import sys
import os

# Add recommender package to path
sys.path.append('recommender')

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
            password=''  # Change this to your MySQL password
        )
        
        if connection.is_connected():
            print("✓ Connected to MySQL database")
            return connection
    except Error as e:
        print(f"✗ Error connecting to database: {e}")
        return None

def load_data_from_db(connection):
    """Load data from database"""
    print("\\nLoading data from database...")
    
    # Load courses with category names
    courses_query = """
        SELECT c.*, cat.category_name 
        FROM courses c
        LEFT JOIN categories cat ON c.category_id = cat.category_id
    """
    courses_df = pd.read_sql(courses_query, connection)
    print(f"  ✓ Loaded {len(courses_df)} courses")
    
    # Load interactions
    interactions_query = """
        SELECT i.*, e.enrollment_id as enrolled
        FROM interactions i
        LEFT JOIN enrollments e ON i.user_id = e.user_id AND i.course_id = e.course_id
    """
    interactions_df = pd.read_sql(interactions_query, connection)
    print(f"  ✓ Loaded {len(interactions_df)} interactions")
    
    # Load users
    users_query = "SELECT * FROM users WHERE role='student'"
    users_df = pd.read_sql(users_query, connection)
    print(f"  ✓ Loaded {len(users_df)} users")
    
    return courses_df, interactions_df, users_df

def train_content_based_model(courses_df):
    """Train content-based recommender"""
    print("\\n" + "="*60)
    print("TRAINING CONTENT-BASED MODEL")
    print("="*60)
    
    model = ContentBasedRecommender()
    model.create_content_vector(courses_df)
    model.compute_similarity()
    
    # Save model
    os.makedirs('models', exist_ok=True)
    model.save_model('models/content_based_model.pkl')
    
    return model

def train_collaborative_model(interactions_df):
    """Train collaborative filtering model"""
    print("\\n" + "="*60)
    print("TRAINING COLLABORATIVE FILTERING MODEL")
    print("="*60)
    
    model = CollaborativeRecommender(approach='item')
    model.create_user_item_matrix(interactions_df)
    model.compute_similarity()
    
    # Save model
    model.save_model('models/collaborative_model.pkl')
    
    return model

def evaluate_models(content_model, collab_model, courses_df, interactions_df, users_df):
    """Evaluate model performance"""
    print("\\n" + "="*60)
    print("MODEL EVALUATION")
    print("="*60)
    
    # Select test users (users with at least 5 interactions)
    interaction_counts = interactions_df.groupby('user_id').size()
    test_users = interaction_counts[interaction_counts >= 5].index[:20]
    
    print(f"\\nEvaluating on {len(test_users)} test users...")
    
    content_precisions = []
    collab_precisions = []
    hybrid_precisions = []
    
    hybrid_model = HybridRecommender()
    hybrid_model.content_model = content_model
    hybrid_model.collab_model = collab_model
    
    for user_id in test_users:
        # Get user's actual interactions
        user_interactions = interactions_df[interactions_df['user_id'] == user_id]
        
        # Split: 80% for recommendation, 20% for testing
        n_test = max(1, int(len(user_interactions) * 0.2))
        test_courses = set(user_interactions.tail(n_test)['course_id'])
        train_interactions = user_interactions.head(-n_test)
        
        # Get recommendations
        content_recs = content_model.get_user_recommendations(
            train_interactions, courses_df, top_n=10
        )
        collab_recs = collab_model.get_user_recommendations(user_id, top_n=10)
        hybrid_recs = hybrid_model.get_recommendations(
            user_id, train_interactions, courses_df, top_n=10
        )
        
        # Calculate precision
        content_rec_ids = set([r['course_id'] for r in content_recs])
        collab_rec_ids = set([r['course_id'] for r in collab_recs])
        hybrid_rec_ids = set([r['course_id'] for r in hybrid_recs])
        
        content_precision = len(content_rec_ids & test_courses) / len(content_rec_ids) if content_rec_ids else 0
        collab_precision = len(collab_rec_ids & test_courses) / len(collab_rec_ids) if collab_rec_ids else 0
        hybrid_precision = len(hybrid_rec_ids & test_courses) / len(hybrid_rec_ids) if hybrid_rec_ids else 0
        
        content_precisions.append(content_precision)
        collab_precisions.append(collab_precision)
        hybrid_precisions.append(hybrid_precision)
    
    # Print results
    print("\\nEvaluation Results:")
    print(f"  Content-Based:")
    print(f"    Precision: {np.mean(content_precisions):.4f}")
    print(f"  Collaborative:")
    print(f"    Precision: {np.mean(collab_precisions):.4f}")
    print(f"  Hybrid:")
    print(f"    Precision: {np.mean(hybrid_precisions):.4f}")
    
    return {
        'content': np.mean(content_precisions),
        'collaborative': np.mean(collab_precisions),
        'hybrid': np.mean(hybrid_precisions)
    }

def main():
    """Main training pipeline"""
    print("="*60)
    print("E-LEARNING RECOMMENDER SYSTEM - MODEL TRAINING")
    print("="*60)
    
    # Connect to database
    connection = connect_database()
    if not connection:
        return
    
    try:
        # Load data
        courses_df, interactions_df, users_df = load_data_from_db(connection)
        
        # Train models
        content_model = train_content_based_model(courses_df)
        collab_model = train_collaborative_model(interactions_df)
        
        # Evaluate
        results = evaluate_models(
            content_model, collab_model, 
            courses_df, interactions_df, users_df
        )
        
        print("\\n" + "="*60)
        print("TRAINING COMPLETED SUCCESSFULLY!")
        print("="*60)
        print("\\nModels saved in 'models/' directory:")
        print("  - content_based_model.pkl")
        print("  - collaborative_model.pkl")
        print("\\nYou can now use these models in your web application.")
        
    except Exception as e:
        print(f"\\n✗ Error during training: {e}")
        import traceback
        traceback.print_exc()
    
    finally:
        if connection.is_connected():
            connection.close()
            print("\\nDatabase connection closed.")

if __name__ == "__main__":
    main()