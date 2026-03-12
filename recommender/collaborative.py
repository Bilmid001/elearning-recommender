# ========================================
# FILE 4: recommender/collaborative.py
# ========================================
COLLABORATIVE_PY = '''
"""
Collaborative Filtering Algorithm
User-Based and Item-Based Approaches
"""

import pandas as pd
import numpy as np
from scipy.sparse import csr_matrix
from sklearn.metrics.pairwise import cosine_similarity
import joblib

class CollaborativeRecommender:
    def __init__(self, approach='item'):
        """
        approach: 'user' for user-based, 'item' for item-based
        """
        self.approach = approach
        self.user_item_matrix = None
        self.similarity_matrix = None
        self.user_ids = None
        self.course_ids = None
        
    def create_user_item_matrix(self, interactions_df):
        """
        Create user-item interaction matrix
        Values represent interaction strength (0-10 scale)
        """
        print(f"Creating user-item matrix ({self.approach}-based)...")
        
        # Calculate interaction strength
        interactions_df['strength'] = 0
        
        # Add points for different interaction types
        interactions_df.loc[interactions_df['interaction_type'] == 'view', 'strength'] += 1
        interactions_df.loc[interactions_df['interaction_type'] == 'click', 'strength'] += 2
        
        # For enrollments (from enrollments table if joined)
        if 'enrolled' in interactions_df.columns:
            interactions_df.loc[interactions_df['enrolled'] == 1, 'strength'] += 5
        
        # For ratings
        if 'rating' in interactions_df.columns:
            interactions_df.loc[interactions_df['rating'].notna(), 'strength'] += interactions_df['rating'] * 2
        
        # For completions
        interactions_df.loc[interactions_df['interaction_type'] == 'complete', 'strength'] += 10
        
        # Time spent (cap at 5 points)
        if 'duration_minutes' in interactions_df.columns:
            time_points = (interactions_df['duration_minutes'] / 10).clip(upper=5)
            interactions_df['strength'] += time_points
        
        # Normalize to 0-10 scale
        max_strength = interactions_df['strength'].max()
        if max_strength > 0:
            interactions_df['strength'] = (interactions_df['strength'] / max_strength) * 10
        
        # Pivot to create matrix
        matrix_df = interactions_df.pivot_table(
            index='user_id',
            columns='course_id',
            values='strength',
            fill_value=0,
            aggfunc='max'
        )
        
        self.user_ids = matrix_df.index.values
        self.course_ids = matrix_df.columns.values
        self.user_item_matrix = matrix_df.values
        
        print(f"✓ User-Item matrix created: {self.user_item_matrix.shape}")
        print(f"  Users: {len(self.user_ids)}, Courses: {len(self.course_ids)}")
        
        # Calculate sparsity
        sparsity = 1 - (np.count_nonzero(self.user_item_matrix) / self.user_item_matrix.size)
        print(f"  Sparsity: {sparsity:.2%}")
        
        return self.user_item_matrix
    
    def compute_similarity(self):
        """Compute similarity matrix"""
        print(f"Computing {self.approach}-based similarities...")
        
        if self.approach == 'user':
            # User-user similarity
            self.similarity_matrix = cosine_similarity(self.user_item_matrix)
        else:
            # Item-item similarity
            self.similarity_matrix = cosine_similarity(self.user_item_matrix.T)
        
        print(f"✓ Similarity matrix computed: {self.similarity_matrix.shape}")
        return self.similarity_matrix
    
    def get_user_recommendations(self, user_id, top_n=20):
        """
        Get recommendations for a user
        """
        # Find user index
        user_idx = np.where(self.user_ids == user_id)[0]
        
        if len(user_idx) == 0:
            return []
        
        user_idx = user_idx[0]
        
        if self.approach == 'user':
            return self._user_based_recommend(user_idx, top_n)
        else:
            return self._item_based_recommend(user_idx, top_n)
    
    def _user_based_recommend(self, user_idx, top_n):
        """User-based collaborative filtering"""
        # Get similar users (exclude self)
        user_similarities = self.similarity_matrix[user_idx].copy()
        user_similarities[user_idx] = 0
        
        # Get top K similar users
        k = min(10, len(user_similarities) - 1)
        similar_user_indices = np.argsort(user_similarities)[-k:][::-1]
        
        # Predict ratings for all courses
        predictions = np.zeros(len(self.course_ids))
        
        for course_idx in range(len(self.course_ids)):
            # Skip if user already interacted with this course
            if self.user_item_matrix[user_idx, course_idx] > 0:
                continue
            
            # Weighted average of similar users' ratings
            numerator = 0
            denominator = 0
            
            for sim_user_idx in similar_user_indices:
                rating = self.user_item_matrix[sim_user_idx, course_idx]
                similarity = user_similarities[sim_user_idx]
                
                if rating > 0:
                    numerator += similarity * rating
                    denominator += similarity
            
            if denominator > 0:
                predictions[course_idx] = numerator / denominator
        
        # Get top N predictions
        top_indices = np.argsort(predictions)[-top_n:][::-1]
        
        recommendations = [
            {
                'course_id': int(self.course_ids[idx]),
                'score': float(predictions[idx]),
                'algorithm': 'collaborative'
            }
            for idx in top_indices if predictions[idx] > 0
        ]
        
        return recommendations
    
    def _item_based_recommend(self, user_idx, top_n):
        """Item-based collaborative filtering"""
        # Get courses user has interacted with
        user_interactions = self.user_item_matrix[user_idx]
        interacted_indices = np.where(user_interactions > 0)[0]
        
        if len(interacted_indices) == 0:
            return []
        
        # Predict ratings for all courses
        predictions = np.zeros(len(self.course_ids))
        
        for course_idx in range(len(self.course_ids)):
            # Skip if user already interacted
            if user_interactions[course_idx] > 0:
                continue
            
            # Weighted average based on similar courses
            numerator = 0
            denominator = 0
            
            for interacted_idx in interacted_indices:
                similarity = self.similarity_matrix[course_idx, interacted_idx]
                rating = user_interactions[interacted_idx]
                
                numerator += similarity * rating
                denominator += abs(similarity)
            
            if denominator > 0:
                predictions[course_idx] = numerator / denominator
        
        # Get top N
        top_indices = np.argsort(predictions)[-top_n:][::-1]
        
        recommendations = [
            {
                'course_id': int(self.course_ids[idx]),
                'score': float(predictions[idx]),
                'algorithm': 'collaborative'
            }
            for idx in top_indices if predictions[idx] > 0
        ]
        
        return recommendations
    
    def save_model(self, filepath='models/collaborative_model.pkl'):
        """Save model"""
        joblib.dump({
            'approach': self.approach,
            'user_item_matrix': self.user_item_matrix,
            'similarity_matrix': self.similarity_matrix,
            'user_ids': self.user_ids,
            'course_ids': self.course_ids
        }, filepath)
        print(f"✓ Model saved to {filepath}")
    
    def load_model(self, filepath='models/collaborative_model.pkl'):
        """Load model"""
        data = joblib.load(filepath)
        self.approach = data['approach']
        self.user_item_matrix = data['user_item_matrix']
        self.similarity_matrix = data['similarity_matrix']
        self.user_ids = data['user_ids']
        self.course_ids = data['course_ids']
        print(f"✓ Model loaded from {filepath}")
'''

print("E-Learning Recommender System - Complete Code Package")
print("="*60)
print("\\nThis package includes:")
print("1. Database schema (SQL)")
print("2. Content-based recommender (Python)")
print("3. Collaborative filtering (Python)")
print("4. Hybrid recommendation engine")
print("5. PHP backend for web interface")
print("6. Model training scripts")
print("\\nAll files are ready for deployment and testing.")