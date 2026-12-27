my $old = <<'OLD';
                return self::get_user_groupings($userid, $this->course->id);
            }
        }
        return [];
OLD
chop $old;
my $new = <<'NEW';
                return [];
            }
        }
        return [];
NEW
chop $new;
s/\Q$old\E/$new/ or die "T05 did not match";
